# Product catalog data model

This document describes the first catalog foundation migration.

## Core rules

- Every product has at least one variant, including products sold in only one configuration.
- Product-level data describes the catalog item; SKU, barcode, price and inventory belong to the variant.
- All internal prices are integer **toman** values. Do not use floating-point types for money.
- Inventory is warehouse-scoped. The first migration creates one default warehouse, while the schema supports more warehouses later.
- Available stock is calculated as `quantity - reserved_quantity`. Reservation and stock movement operations must be performed in database transactions with row locks.
- Existing product `price` and `stock` columns are intentionally retained for compatibility. The migration copies their values into a default variant and its inventory row. They are legacy fields and must not be used by new catalog code as the source of truth.
- Historical order lines must store snapshots of product title, variant name, SKU, unit price and quantities; they must not depend on mutable catalog rows.

## Tables

| Table | Responsibility |
| --- | --- |
| `products` | Product title/name, slug, descriptions, category, brand and publication state |
| `brands` | Brand identity and metadata |
| `categories` | Hierarchical categories |
| `product_variants` | SKU, barcode, price, compare-at price, internal cost and active state |
| `warehouses` | Stock locations; one default location is created initially |
| `inventory` | On-hand and reserved quantities per variant and warehouse |
| `inventory_movements` | Append-only stock movement history |
| `attributes` / `attribute_values` | Reusable variant attributes such as color and size |
| `product_variant_attribute_values` | Attribute values selected by each variant |
| `product_images` | Product-level or variant-specific image metadata and ordering |

## Validation responsibilities

Application services must ensure that an attribute value belongs to the selected attribute, and that a variant-specific image references a variant belonging to the same product. The database enforces one value per attribute per variant and unique SKUs/barcodes.

## Safe rollout

This is an additive migration. It does not drop or rename the existing product price/stock columns. Back up the database before applying migrations in a real environment, deploy code that reads the new variant/inventory tables, and only remove legacy columns in a separately reviewed migration after all consumers have been migrated.
