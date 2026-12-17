<?php

namespace Config;

/**
 * Reference products shown on the student catalog from the ORSEM 2025 deck.
 * These are examples for presentation and do not create live inventory.
 */
class PaxsProductExamples
{
    public static function all(): array
    {
        return [
            ['name' => 'School uniform set', 'description' => 'Official CSPC school uniform example.', 'price' => 'Female ₱950.00/set · Male ₱900.00/set', 'image' => 'school-uniform.webp', 'category' => 'Apparel'],
            ['name' => 'PE uniform set', 'description' => 'Physical education uniform example from the presentation.', 'price' => '₱1,116.00/set', 'image' => 'pe-uniform.webp', 'category' => 'Apparel'],
            ['name' => 'Scrub suit', 'description' => 'Clinical attire example for CHS nursing and midwifery students.', 'price' => '₱780.00/set', 'image' => 'scrub-suit.webp', 'category' => 'Apparel'],
            ['name' => 'Mouse pad', 'description' => 'Full sublimation custom design.', 'price' => '₱120.00', 'image' => 'mouse-pad.webp', 'category' => 'Custom printing'],
            ['name' => 'Utility bag', 'description' => 'Utility bag example for nursing students.', 'price' => '₱950.00', 'image' => 'utility-bag.webp', 'category' => 'Bags and accessories'],
            ['name' => 'Tote bag', 'description' => 'Full sublimation custom design.', 'price' => '₱150.00', 'image' => 'tote-bag.webp', 'category' => 'Bags and accessories'],
            ['name' => 'Lanyard printing', 'description' => 'Full sublimation lanyard printing.', 'price' => '₱100.00 without engraving · ₱150.00 with engraving', 'image' => 'lanyard.webp', 'category' => 'Custom printing'],
            ['name' => 'USAHS lanyard', 'description' => 'Wholesale full sublimation lanyard with an optional lanyard jacket.', 'price' => '₱60.00 without jacket · ₱70.00 with jacket', 'image' => 'usahs-lanyard.webp', 'category' => 'Accessories'],
            ['name' => 'Clerical table', 'description' => 'Furniture example shown in the PAXS goods presentation.', 'price' => '₱15,000.00 without tabletop · ₱15,999.00 with tabletop', 'image' => 'table.webp', 'category' => 'Furniture'],
            ['name' => 'Executive table', 'description' => 'Furniture example with tabletop.', 'price' => '₱18,499.00 with tabletop', 'image' => 'table.webp', 'category' => 'Furniture'],
            ['name' => 'Colored envelopes', 'description' => 'Colored enrollment and office envelopes in program colors.', 'price' => '₱30.00', 'image' => 'colored-envelopes.webp', 'category' => 'Office supplies'],
            ['name' => 'USAHS polo shirt', 'description' => 'Official USAHS organization polo shirt example.', 'price' => '₱510.00', 'image' => 'usahs-polo.webp', 'category' => 'Apparel'],
            ['name' => 'CSPC polo shirt', 'description' => 'CSPC polo shirt example.', 'price' => '₱500.00', 'image' => 'cspc-polo.webp', 'category' => 'Apparel'],
            ['name' => 'CHS polo shirt', 'description' => 'College of Health Sciences polo shirt example.', 'price' => '₱670.00', 'image' => 'chs-polo.webp', 'category' => 'Apparel'],
            ['name' => 'CSPC patch', 'description' => 'Embroidered CSPC uniform patch.', 'price' => '₱50.00', 'image' => 'cspc-patch.webp', 'category' => 'Accessories'],
            ['name' => 'BSBA-JFINEX shirt', 'description' => 'Organization shirt example with an optional name and position.', 'price' => '₱680.00 · ₱800.00 with name and position', 'image' => 'jfinex-shirt.webp', 'category' => 'Apparel'],
            ['name' => 'T-shirt printing', 'description' => 'Custom shirt printing example.', 'price' => '₱250.00–₱300.00', 'image' => 'tshirt.webp', 'category' => 'Custom printing'],
            ['name' => 'Custom jacket', 'description' => 'Jacket shown with the sublimation and DTF printing examples.', 'price' => '₱800.00–₱900.00', 'image' => 'jacket.webp', 'category' => 'Custom printing'],
            ['name' => 'Sticker printing', 'description' => 'Waterproof vinyl print, A4 size.', 'price' => '₱150.00', 'image' => 'sticker.webp', 'category' => 'Custom printing'],
            ['name' => 'Mug printing', 'description' => 'Customized mugs in the styles shown in the presentation.', 'price' => 'Plain white ₱140.00 · Inner color ₱170.00 · Magic mug ₱180.00', 'image' => 'mugs.webp', 'category' => 'Custom printing'],
            ['name' => 'Mug box', 'description' => 'Optional box for a printed mug.', 'price' => '₱10.00', 'image' => 'mug-box.webp', 'category' => 'Accessories'],
            ['name' => '3D printing', 'description' => 'Filament based 3D printing service.', 'price' => '₱5.00 per gram', 'image' => '3d-printing.webp', 'category' => 'Custom printing'],
            ['name' => 'Book production', 'description' => 'Book binding, printing, and cutting.', 'price' => '₱250.00', 'image' => 'books.webp', 'category' => 'Academic services'],
            ['name' => 'Accounting workbook', 'description' => 'Basic Financial Accounting workbook example.', 'price' => '₱300.00', 'image' => 'accounting-workbook.webp', 'category' => 'Academic services'],
            ['name' => 'Customized sports bottle', 'description' => 'Aluminium sipper bottle, 750 ml capacity.', 'price' => '₱170.00', 'image' => 'sports-bottle.webp', 'category' => 'Custom printing'],
            ['name' => 'Bayani PH footwear', 'description' => 'Proposed CHS offering. Reseller prices require at least 300 orders.', 'price' => 'Retail: Male ₱1,600.00 · Female ₱1,400.00; reseller: Male ₱1,460.00 · Female ₱1,260.00', 'image' => 'bayani-shoes.webp', 'category' => 'Apparel'],
        ];
    }
}
