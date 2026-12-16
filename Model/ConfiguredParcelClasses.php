<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model;

use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassConfigInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassesInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

/**
 * The parcel classes the carrier's configuration lists
 *
 * A stored row that is no valid class is left out, and a setting that cannot be read at all lists nothing: the
 * checkout goes on with the rest. Each stored list is read once per request, so what is wrong with it is logged once.
 */
class ConfiguredParcelClasses implements ParcelClassesInterface
{
    /**
     * Classes by the key of their code, the smallest volume first, for each stored list read so far
     *
     * @var array<string, array<string, ParcelClassInterface>>
     */
    private array $listed = [];

    /**
     * @param ParcelClassConfigInterface $config
     * @param SerializerInterface $serializer Reads the JSON the setting is stored as
     * @param ParcelClassRowReader $rowReader
     * @param ParcelClassCodeKey $codeKey
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ParcelClassConfigInterface $config,
        private readonly SerializerInterface $serializer,
        private readonly ParcelClassRowReader $rowReader,
        private readonly ParcelClassCodeKey $codeKey,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAll(int $storeId): array
    {
        return array_values($this->listed($storeId));
    }

    /**
     * @inheritDoc
     */
    public function find(int $storeId, string $code): ?ParcelClassInterface
    {
        return $this->listed($storeId)[$this->codeKey->from($code)] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function getDefault(int $storeId): ?ParcelClassInterface
    {
        return $this->find($storeId, $this->config->getDefaultClassCode($storeId));
    }

    /**
     * Get the classes of a store view by the key of their code, the smallest volume first
     *
     * @param int $storeId
     * @return array<string, ParcelClassInterface>
     */
    private function listed(int $storeId): array
    {
        $stored = $this->config->getStoredClasses($storeId);

        return $this->listed[$stored] ??= $this->classes($stored);
    }

    /**
     * Read a stored list, logging what is wrong with it
     *
     * @param string $stored
     * @return array<string, ParcelClassInterface>
     */
    private function classes(string $stored): array
    {
        ['classes' => $classes, 'refused' => $refused] = $this->rowReader->read($this->rows($stored));
        foreach ($refused as $number => $refusal) {
            $this->logger->error(sprintf(
                'Parcel classes: row %d is left out. %s Correct the parcel classes in the carrier configuration.',
                $number,
                $refusal->getMessage()
            ));
        }
        uasort(
            $classes,
            static fn (ParcelClassInterface $left, ParcelClassInterface $right): int
                => $left->getVolumeCm3() <=> $right->getVolumeCm3()
        );

        return $classes;
    }

    /**
     * Read the rows of a stored list
     *
     * @param string $stored
     * @return array<array-key, mixed> A list, or a map keyed by the row ids of the admin form
     */
    private function rows(string $stored): array
    {
        if ($stored === '') {
            return [];
        }

        try {
            $rows = $this->serializer->unserialize($stored);
        } catch (\InvalidArgumentException) {
            $rows = null;
        }
        if (is_array($rows)) {
            return $rows;
        }

        $this->logger->error(
            'Parcel classes: the stored setting is not a JSON list of rows, so no class is used. Save the parcel '
            . 'classes in the carrier configuration again.'
        );

        return [];
    }
}
