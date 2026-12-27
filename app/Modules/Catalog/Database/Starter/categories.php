<?php

declare(strict_types=1);

use App\Modules\Partners\Contracts\ProductGroup;

/*
 * The first category tree (KAN-380), loaded by php artisan catalog:seed-categories. Rules: docs/catalog.md
 *
 * Main category => its product group, 'food' => false when nothing inside is food, and what is below it.
 * A name alone is the end of a branch, 'Name' => [...] has sub-categories. Three levels at most.
 *
 * Each main category has one product group, because the group decides which vendors may sell there. That is why
 * bread and eggs are not inside "Milk and dairy". The web address is made from the name, so a name is used once.
 */
return [
    'Fruits and vegetables' => ['group' => ProductGroup::FruitsVegetables, 'below' => [
        'Fresh vegetables' => ['Onion, potato and tomato', 'Leafy vegetables', 'Gourds, beans and more'],
        'Fresh fruits' => ['Everyday fruits', 'Seasonal fruits'],
        'Herbs, ginger and chillies',
    ]],
    'Milk and dairy' => ['group' => ProductGroup::Dairy, 'below' => [
        'Milk' => ['Toned milk', 'Full cream milk', 'Cow milk'],
        'Curd and yogurt',
        'Paneer',
        'Cheese',
        'Butter and ghee',
        'Lassi and buttermilk',
    ]],
    'Bread and eggs' => ['group' => ProductGroup::Grocery, 'below' => [
        'Bread',
        'Buns and pav',
        'Eggs',
    ]],
    'Atta, rice and dal' => ['group' => ProductGroup::Grocery, 'below' => [
        'Atta and flours' => ['Wheat atta', 'Besan, sooji and maida', 'Millet flours'],
        'Rice' => ['Basmati rice', 'Everyday rice'],
        'Dal and pulses',
        'Poha, daliya and murmura',
    ]],
    'Oil, masala and sugar' => ['group' => ProductGroup::Grocery, 'below' => [
        'Cooking oil' => ['Mustard oil', 'Sunflower oil', 'Groundnut oil', 'Other cooking oils'],
        'Masala and spices' => ['Ground spices', 'Whole spices', 'Mixed masala'],
        'Salt, sugar and jaggery',
        'Dry fruits and nuts',
    ]],
    'Tea, coffee and breakfast' => ['group' => ProductGroup::Grocery, 'below' => [
        'Tea',
        'Coffee',
        'Oats and cereals',
        'Honey, jam and spreads',
    ]],
    'Snacks and biscuits' => ['group' => ProductGroup::Grocery, 'below' => [
        'Biscuits and cookies',
        'Chips',
        'Namkeen',
        'Noodles and pasta',
        'Sauces and pickles',
        'Chocolates and sweets',
    ]],
    'Cold drinks and juices' => ['group' => ProductGroup::Grocery, 'below' => [
        'Soft drinks',
        'Juices',
        'Water and soda',
    ]],
    'Frozen food' => ['group' => ProductGroup::Frozen, 'below' => [
        'Frozen vegetables',
        'Frozen snacks',
        'Frozen paratha and roti',
        'Ice cream',
    ]],
    'Home and cleaning' => ['group' => ProductGroup::Grocery, 'food' => false, 'below' => [
        'Laundry',
        'Dishwashing',
        'Floor and bathroom cleaners',
        'Tissues and garbage bags',
    ]],
    'Basic medicines' => ['group' => ProductGroup::BasicMedicines, 'food' => false, 'below' => [
        'Pain relief',
        'Cold and cough',
        'Stomach care',
        'First aid',
    ]],
];
