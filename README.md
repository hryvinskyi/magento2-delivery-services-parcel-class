# Delivery Services Parcel Class for Magento 2

Parcel classes for the [delivery-services carrier](https://github.com/hryvinskyi/magento2-delivery-services) on
Magento Open Source and Adobe Commerce. A parcel class is a standard box your shop ships in. You list the boxes once,
name a box on each product, and the delivery rules use the size of that box.

The module adds two things to the carrier:

- **Parcel classes.** A product of a listed class has the length, width and height of its box in every delivery rule,
  whatever its own dimension attributes say.
- **The action type "Set price per started volume".** A rule can charge an amount for each box volume the basket fills
  or starts.

This page describes version 1.0.0 and is written for the developer who installs and configures the module.

## Requirements

| | Version |
|---|---|
| PHP | 8.3, 8.4 or 8.5 |
| Magento | tested on 2.4.9 |
| `hryvinskyi/magento2-delivery-services` | ^1.0 |
| `hryvinskyi/magento2-delivery-services-admin-ui` | ^1.0 |
| `hryvinskyi/magento2-delivery-services-api` | ^1.0 |

Composer installs these packages, and the ones they need, if the shop does not have them. How to set up the carrier
itself is in the [carrier's guide](https://github.com/hryvinskyi/magento2-delivery-services/blob/main/docs/delivery-services-guide.md).

## Installation

Run the commands in the Magento root directory, as the user who owns the Magento files.

```bash
composer config repositories.delivery-services-parcel-class vcs https://github.com/hryvinskyi/magento2-delivery-services-parcel-class.git
composer require hryvinskyi/magento2-delivery-services-parcel-class:"^1.0"
bin/magento module:enable Hryvinskyi_Base Hryvinskyi_AdminUi Hryvinskyi_UiFormElements Hryvinskyi_DeliveryServicesApi Hryvinskyi_DeliveryServices Hryvinskyi_DeliveryServicesAdminUi Hryvinskyi_DeliveryServicesParcelClass
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento setup:static-content:deploy -f  # production mode only
bin/magento cache:flush
```

The first command tells Composer to read the package from this repository.

Check that the module is on:

```bash
bin/magento module:status Hryvinskyi_DeliveryServicesParcelClass
```

```
Hryvinskyi_DeliveryServicesParcelClass : Module is enabled
```

Installing the module changes no price. Products keep their own dimensions until you list a parcel class and choose the
attribute.

## How it works

For each product in the basket, the carrier asks for its weight, its three sides and the attributes the rules read. The
module answers with the sides of a box:

1. It reads the product attribute chosen in **Parcel Class Attribute**.
2. If the value is the code of a listed class, the product gets the sides of that class.
3. If the value is empty or names a class that is not listed, the product gets the sides of the class chosen in
   **Products without a parcel class**.
4. If no such class is chosen, the product keeps its own dimensions.

Weights and attribute values never change. The box sides reach everything the carrier calculates from dimensions: the
volumetric and billable weight, and the conditions on the size of an item.

The module compares codes without regard to letter case and to spaces around them: `small`, `Small` and ` SMALL ` are
one code. For a dropdown attribute, the code is the Admin label of the option.

## Configuration

### List the boxes

Go to **Stores** > **Settings** > **Configuration** > **Sales** > **Delivery Methods** > **Delivery Services**.
Without Magento's in-store pickup modules, the section is called **Shipping Methods**.

1. Under **Parcel Classes**, click **Add a parcel class** for each box. Enter its code and its length, width and height
   in centimetres.
2. In **Parcel Class Attribute**, select the product attribute that holds the code.
3. Click **Save Config**.
4. If products without a class should count as one of the boxes, select it in **Products without a parcel class** and
   save again. The list shows saved classes only.

| Setting | Path | Default | Effect |
|---|---|---|---|
| **Parcel Classes** | `carriers/deliveryservices/parcel_classes` | empty | The boxes. Stored as JSON. |
| **Parcel Class Attribute** | `carriers/deliveryservices/parcel_class_attribute` | not configured | The product attribute whose value is the code of a class. |
| **Products without a parcel class** | `carriers/deliveryservices/parcel_class_default` | no default class | The class of products with no class of their own. |

Each setting can be set at the default and the website scope.

### Charge per box

1. Go to **Stores** > **Delivery Services** > **Rules** and click **Add New Rule**.
2. Under **General**, enter the **Code** and the **Name**, and set **Active** and the **Priority**.
3. Under **Applies to**, select the services.
4. Under **Action**, select **Set price per started volume (threshold in cm³)**.
5. In **Amount**, enter the price of one step.
6. In **Threshold**, enter the volume of one step in cubic centimetres. Use length × width × height of the box.
7. Click **Save**.

Example: a box of 40 × 30 × 10 cm has a volume of 12000 cm³. With **Amount** `4.50` and **Threshold** `12000`:

| Volume of the basket | Started steps | Price |
|---|---|---|
| unknown (0) | 1 | 4.50 |
| 12000 cm³ | 1 | 4.50 |
| 12001 cm³ | 2 | 9.00 |
| 30000 cm³ | 3 | 13.50 |

The action sets the price, like **Set price**. Of all the rules with one of these two actions, only the first that
applies counts, and the lowest **Priority** number is first. Surcharges and the minimum and maximum price apply to the
result. The code of the action type is `price_per_volume_step`.

The volume is a sum. The module does not work out how items fit into a box.

## Use the classes in your code

Inject `Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassesInterface`:

| Method | Returns |
|---|---|
| `getAll(int $storeId)` | Every class, the smallest volume first |
| `find(int $storeId, string $code)` | The class with that code, or `null` |
| `getDefault(int $storeId)` | The class of products without one, or `null` |

Each class is an `Api\Data\ParcelClassInterface` with `getCode()`, `getLengthCm()`, `getWidthCm()`, `getHeightCm()` and
`getVolumeCm3()`.

```php
use Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassesInterface;

class LargestBox
{
    public function __construct(
        private readonly ParcelClassesInterface $parcelClasses
    ) {
    }

    public function volumeCm3(int $storeId): ?float
    {
        $classes = $this->parcelClasses->getAll($storeId);

        return $classes === [] ? null : end($classes)->getVolumeCm3();
    }
}
```

Both interfaces are marked `@api`. Declare the package in your module's `composer.json` and
`Hryvinskyi_DeliveryServicesParcelClass` in the sequence of its `module.xml`.

## Troubleshooting

| What you see | Cause | Fix |
|---|---|---|
| `Root composer.json requires hryvinskyi/magento2-delivery-services-parcel-class, it could not be found in any version, there may be a typo in the package name.` | Composer does not know this repository. | Run the `composer config` command from [Installation](#installation). |
| `Row 2: enter the length, width and height of "L" in centimetres, each a number above zero, for example 17 or 12.5.` | A side is empty, zero or not a number. | Correct the row and save again. Use a point in decimals. |
| `Row 3: the parcel class "s" is already listed in an earlier row.` | Two rows have the same code. Letter case and the spaces around a code do not count. | Give one of them another code. |
| A product keeps its own dimensions. | No attribute is chosen, or the product's value is not the code of a listed class and no default class is chosen. | Compare the value with the code. For a dropdown, compare the Admin label of the option. |
| `Parcel classes: row 1 is left out.` in `var/log/system.log` | The stored setting holds a row that is not a valid class, for example after an import. | Open the settings, correct the row and save. |

## Uninstall

First delete each rule that uses **Set price per started volume**, or give it another action. Without the module the
carrier cannot evaluate such a rule, and it stops offering the services the rule applies to.

```bash
bin/magento module:disable Hryvinskyi_DeliveryServicesParcelClass
composer remove hryvinskyi/magento2-delivery-services-parcel-class
composer config --unset repositories.delivery-services-parcel-class
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento setup:static-content:deploy -f  # production mode only
bin/magento cache:flush
```

The module has no database tables. The three settings stay in `core_config_data` under the paths listed in
[List the boxes](#list-the-boxes).

## Versions

The package follows [semantic versioning](https://semver.org). Each version is described on the
[releases page](https://github.com/hryvinskyi/magento2-delivery-services-parcel-class/releases).

## License

[MIT](LICENSE)
