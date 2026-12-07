<?php
if (! defined('ABSPATH')) exit;  // if direct access

/*
  ComboStore's built-in WordPress roles.

  Each starts with only `read`. What a role may do in the dashboard is a set
  of ComboStore capabilities on the role - cstore_{view|create|edit|delete}_{item},
  e.g. cstore_view_products (the Products menu), cstore_edit_products (update
  products), cstore_view_orders, cstore_edit_orders. They are given and taken
  in Settings → Roles & Permissions, where administrators can also create
  roles of their own (slugs starting with cstore_).

  The capability catalogue, the defaults each role starts with and the REST
  gate live in src/Classes/ComboStoreRolePermissions.php; its seed() runs after
  this on activation (and once on upgrade) and gives these roles their
  default capabilities.
*/

/** slug => display name. */
function combo_store_builtin_roles()
{
  return [
    'store_manager' => 'Store Manager',
    'support_agent' => 'Support Agent',
    'rider'         => 'Rider',
    'supplier'      => 'Supplier',
    'seller'        => 'Seller',
    'affiliate'     => 'Affiliates',
    'customer'      => 'Customer',
  ];
}

add_action("combo_store_activation", "combo_store_add_role_affiliates");

/* Registers any built-in role that is missing. Existing roles - and the
   capabilities given to them in Settings - are left as they are. */
function combo_store_add_role_affiliates()
{
  foreach (combo_store_builtin_roles() as $slug => $name) {
    if (get_role($slug)) continue;

    add_role($slug, $name, [
      'read' => true,
      'edit_posts' => false,
      'publish_posts' => false,
      'manage_options' => false,
    ]);
  }
}
