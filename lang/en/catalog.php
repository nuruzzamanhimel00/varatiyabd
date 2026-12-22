<?php

return [

    'attributes' => [
        'name_bn' => 'Bangla name',
        'name_en' => 'English name',
        'slug' => 'slug',
        'icon' => 'icon',
        'key' => 'key',
        'label_bn' => 'Bangla label',
        'label_en' => 'English label',
        'type' => 'field type',
        'options' => 'options',
        'latitude' => 'latitude',
        'longitude' => 'longitude',
        'city_id' => 'city',
        'parent_id' => 'parent',
        'direction' => 'direction',
        'is_active' => 'status',
    ],

    'validation' => [
        'duplicate_option' => 'Each option value must be unique.',
        'invalid_level' => 'Unknown location level.',
        'city_other_district' => 'The selected city belongs to a different district.',
    ],

    'blockers' => [
        'subcategories' => 'it has subcategories',
        'properties' => 'listings use it',
        'attribute_values' => 'listings store values for its attributes',
        'districts' => 'it has districts',
        'cities' => 'it has cities',
        'upazilas' => 'it has thanas/upazilas',
        'areas' => 'it has areas',
    ],

    'flash' => [
        'category_created' => 'Category created.',
        'category_updated' => 'Category updated.',
        'category_deleted' => 'Category deleted.',
        'category_activated' => 'Category activated.',
        'category_deactivated' => 'Category deactivated.',
        'category_in_use' => 'This category cannot be deleted because :reasons. Deactivate it instead.',
        'subcategory_created' => 'Subcategory created.',
        'subcategory_updated' => 'Subcategory updated.',
        'subcategory_deleted' => 'Subcategory deleted.',
        'subcategory_activated' => 'Subcategory activated.',
        'subcategory_deactivated' => 'Subcategory deactivated.',
        'subcategory_has_attributes' => 'This subcategory cannot be deleted because some attributes are limited to it. Change those attributes first.',
        'subcategory_in_use' => 'This subcategory cannot be deleted because listings use it. Deactivate it instead.',
        'attribute_created' => 'Field created.',
        'attribute_updated' => 'Field updated.',
        'attribute_deleted' => 'Field deleted.',
        'attribute_activated' => 'Field activated.',
        'attribute_deactivated' => 'Field deactivated.',
        'attribute_in_use' => 'This field cannot be deleted because listings store values for it. Deactivate it instead.',
        'location_created' => 'Location created.',
        'location_updated' => 'Location updated.',
        'location_deleted' => 'Location deleted.',
        'location_activated' => 'Location activated.',
        'location_deactivated' => 'Location deactivated.',
        'location_in_use' => 'This location cannot be deleted because :reasons. Deactivate it instead.',
    ],

];
