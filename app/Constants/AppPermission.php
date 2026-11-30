<?php

namespace App\Constants;

class AppPermission
{
    const string VIEW_PERMISSIONS = 'View Permissions';

    const string MANAGE_ROLES = 'Manage Roles';

    const string VIEW_USERS = 'View Users';

    const string CREATE_USERS = 'Create Users';

    const string UPDATE_USERS = 'Update Users';

    const string DEACTIVATE_USERS = 'Deactivate Users';

    const string VIEW_CUSTOMERS = 'View Customers';

    const string MANAGE_CUSTOMERS = 'Manage Customers';

    const string VIEW_SUPPLIERS = 'View Suppliers';

    const string MANAGE_SUPPLIERS = 'Manage Suppliers';

    const string VIEW_PRODUCTS = 'View Products';

    const string MANAGE_PRODUCTS = 'Manage Products';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::VIEW_PERMISSIONS,
            self::MANAGE_ROLES,
            self::VIEW_USERS,
            self::CREATE_USERS,
            self::UPDATE_USERS,
            self::DEACTIVATE_USERS,
            self::VIEW_CUSTOMERS,
            self::MANAGE_CUSTOMERS,
            self::VIEW_SUPPLIERS,
            self::MANAGE_SUPPLIERS,
            self::VIEW_PRODUCTS,
            self::MANAGE_PRODUCTS,
        ];
    }
}
