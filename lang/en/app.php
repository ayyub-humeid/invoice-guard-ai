<?php

return [
    // ── Navigation ──
    'nav' => [
        'vendors' => 'Vendors',
        'items' => 'Items',
        'contracts' => 'Contracts',
    ],

    // ── Shared ──
    'actions' => 'Actions',
    'save' => 'Save',
    'cancel' => 'Cancel',
    'close' => 'Close',
    'delete' => 'Delete',
    'edit' => 'Edit',
    'create' => 'Create',
    'search' => 'Search...',
    'confirm_delete' => 'Are you sure you want to delete this?',
    'no_results' => 'No results found.',
    'showing' => 'Showing :from to :to of :total',

    // ── Auth ──
    'auth' => [
        'login' => 'Log in',
        'login_desc' => 'Enter your credentials to access your account',
        'email' => 'Email address',
        'password' => 'Password',
        'remember' => 'Remember me',
        'forgot_password' => 'Forgot password?',
        'logging_in' => 'Authenticating...',
        'hero_title' => 'Catch Vendor Overcharges',
        'hero_desc' => 'Log in to your account to reconcile invoices against contract pricing effortlessly.',
    ],

    // ── Vendors ──
    'vendors' => [
        'title' => 'Vendors',
        'create' => 'Add Vendor',
        'edit' => 'Edit Vendor',
        'delete_title' => 'Delete Vendor',
        'delete_body' => 'This vendor and all associated data will be permanently deleted.',
        'name' => 'Vendor Name',
        'tax_number' => 'Tax Number',
        'contact_email' => 'Email',
        'contact_phone' => 'Phone',
        'created_at' => 'Created At',
        'created' => 'Vendor created successfully.',
        'updated' => 'Vendor updated successfully.',
        'deleted' => 'Vendor deleted successfully.',
    ],

    // ── Items ──
    'items' => [
        'title' => 'Items',
        'create' => 'Add Item',
        'edit' => 'Edit Item',
        'delete_title' => 'Delete Item',
        'delete_body' => 'This item and all associated data will be permanently deleted.',
        'name' => 'Item Name',
        'sku' => 'SKU',
        'base_uom' => 'Base UOM',
        'uom_conversions' => 'UOM Conversions',
        'uom_name' => 'Unit Name',
        'uom_factor' => 'Conversion Factor',
        'view_conversions' => 'View Units',
        'add_conversion' => 'Add Conversion',
        'created_at' => 'Created At',
        'created' => 'Item created successfully.',
        'updated' => 'Item updated successfully.',
        'deleted' => 'Item deleted successfully.',
    ],

    // ── Contracts ──
    'contracts' => [
        'title' => 'Contracts',
        'create' => 'Add Contract',
        'edit' => 'Edit Contract',
        'delete_title' => 'Delete Contract',
        'delete_body' => 'This contract and all its items and tiers will be permanently deleted.',
        'contract_number' => 'Contract Number',
        'vendor' => 'Vendor',
        'valid_from' => 'Valid From',
        'valid_to' => 'Valid To',
        'currency' => 'Currency',
        'status' => 'Status',
        'notes' => 'Notes',
        'lines' => 'Contract Lines',
        'add_line' => 'Add Item',
        'select_item' => 'Select Item',
        'select_vendor' => 'Select Vendor',
        'tiers' => 'Pricing Tiers',
        'add_tier' => 'Add Tier',
        'min_qty' => 'Min Qty',
        'agreed_price' => 'Agreed Price',
        'free_goods_rule' => 'Free Goods Rule (JSON)',
        'created_at' => 'Created At',
        'created' => 'Contract created successfully.',
        'updated' => 'Contract updated successfully.',
        'deleted' => 'Contract deleted successfully.',
        'filters' => [
            'vendor' => 'Filter by Vendor',
            'status' => 'Filter by Status',
            'date_from' => 'Date From',
            'date_to' => 'Date To',
        ],
        'active' => 'Active',
        'inactive' => 'In-Active',

    ],

    // ── UOM labels ──
    'uom' => [
        'piece' => 'Piece',
        'carton' => 'Carton',
        'box' => 'Box',
        'bag' => 'Bag',
        'kg' => 'Kilogram',
        'gram' => 'Gram',
        'liter' => 'Liter',
        'ml' => 'Milliliter',
        'bottle' => 'Bottle',
        'unit' => 'Unit',
    ],

];
