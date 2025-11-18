<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Core\Branch;
use App\Models\Core\SubscriptionPlan;
use App\Models\Inventory\Category;
use App\Models\Inventory\Brand;
use App\Models\Inventory\Unit;
use App\Models\Inventory\Product;
use App\Models\Inventory\Stock;
use App\Models\CRM\Customer;
use App\Models\CRM\CustomerGroup;
use App\Models\Accounting\PaymentMethod;
use App\Models\Accounting\ExpenseCategory;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create permissions
        $permissions = [
            'view_dashboard',
            'manage_pos',
            'view_products', 'create_products', 'edit_products', 'delete_products',
            'view_stock', 'adjust_stock', 'transfer_stock',
            'view_sales', 'create_sales', 'edit_sales', 'void_sales', 'return_sales',
            'view_purchases', 'create_purchases', 'edit_purchases',
            'view_customers', 'create_customers', 'edit_customers', 'delete_customers',
            'view_suppliers', 'create_suppliers', 'edit_suppliers', 'delete_suppliers',
            'view_expenses', 'create_expenses', 'edit_expenses', 'delete_expenses',
            'view_reports', 'export_reports',
            'manage_settings', 'manage_users', 'manage_branches',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles
        $owner = Role::create(['name' => 'owner']);
        $owner->givePermissionTo(Permission::all());

        $manager = Role::create(['name' => 'manager']);
        $manager->givePermissionTo([
            'view_dashboard', 'manage_pos',
            'view_products', 'create_products', 'edit_products',
            'view_stock', 'adjust_stock', 'transfer_stock',
            'view_sales', 'create_sales', 'edit_sales', 'void_sales', 'return_sales',
            'view_purchases', 'create_purchases', 'edit_purchases',
            'view_customers', 'create_customers', 'edit_customers',
            'view_suppliers', 'create_suppliers', 'edit_suppliers',
            'view_expenses', 'create_expenses', 'edit_expenses',
            'view_reports', 'export_reports',
        ]);

        $cashier = Role::create(['name' => 'cashier']);
        $cashier->givePermissionTo([
            'view_dashboard', 'manage_pos',
            'view_products',
            'view_sales', 'create_sales',
            'view_customers', 'create_customers',
        ]);

        $stockManager = Role::create(['name' => 'stock_manager']);
        $stockManager->givePermissionTo([
            'view_dashboard',
            'view_products', 'create_products', 'edit_products',
            'view_stock', 'adjust_stock', 'transfer_stock',
            'view_purchases', 'create_purchases', 'edit_purchases',
            'view_suppliers', 'create_suppliers', 'edit_suppliers',
        ]);

        Role::create(['name' => 'accountant'])->givePermissionTo([
            'view_dashboard',
            'view_sales',
            'view_purchases',
            'view_expenses', 'create_expenses', 'edit_expenses',
            'view_reports', 'export_reports',
        ]);

        // Create subscription plans
        SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'description' => 'Perfect for small pharmacies',
            'price' => 2999,
            'billing_cycle' => 'monthly',
            'trial_days' => 14,
            'max_branches' => 1,
            'max_users' => 3,
            'max_products' => 500,
            'features' => ['pos', 'inventory', 'reports'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        SubscriptionPlan::create([
            'name' => 'Professional',
            'slug' => 'professional',
            'description' => 'For growing pharmacies',
            'price' => 5999,
            'billing_cycle' => 'monthly',
            'trial_days' => 14,
            'max_branches' => 3,
            'max_users' => 10,
            'max_products' => 2000,
            'features' => ['pos', 'inventory', 'reports', 'multi_branch', 'api_access'],
            'is_active' => true,
            'sort_order' => 2,
        ]);

        SubscriptionPlan::create([
            'name' => 'Enterprise',
            'slug' => 'enterprise',
            'description' => 'For pharmacy chains',
            'price' => 14999,
            'billing_cycle' => 'monthly',
            'trial_days' => 14,
            'max_branches' => -1,
            'max_users' => -1,
            'max_products' => -1,
            'features' => ['pos', 'inventory', 'reports', 'multi_branch', 'api_access', 'priority_support', 'custom_reports'],
            'is_active' => true,
            'sort_order' => 3,
        ]);

        // Create payment methods
        PaymentMethod::create(['name' => 'Cash', 'code' => 'cash', 'is_active' => true, 'is_default' => true, 'sort_order' => 1]);
        PaymentMethod::create(['name' => 'M-PESA', 'code' => 'mpesa', 'is_active' => true, 'sort_order' => 2]);
        PaymentMethod::create(['name' => 'Card', 'code' => 'card', 'is_active' => true, 'sort_order' => 3]);
        PaymentMethod::create(['name' => 'Bank Transfer', 'code' => 'bank_transfer', 'is_active' => true, 'sort_order' => 4]);
        PaymentMethod::create(['name' => 'Credit', 'code' => 'credit', 'is_active' => true, 'sort_order' => 5]);

        // Create expense categories
        ExpenseCategory::create(['name' => 'Rent', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Utilities', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Salaries', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Transport', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Office Supplies', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Marketing', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Maintenance', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Other', 'is_active' => true]);

        // Create customer groups
        CustomerGroup::create(['name' => 'Regular', 'discount_percent' => 0, 'is_active' => true]);
        CustomerGroup::create(['name' => 'Member', 'discount_percent' => 5, 'is_active' => true]);
        CustomerGroup::create(['name' => 'VIP', 'discount_percent' => 10, 'is_active' => true]);
        CustomerGroup::create(['name' => 'Wholesale', 'discount_percent' => 15, 'is_active' => true]);

        // Create sample branch and user for testing
        $branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MAIN001',
            'phone' => '+254700000000',
            'email' => 'main@pharmacy.com',
            'address' => '123 Health Street',
            'city' => 'Nairobi',
            'country' => 'Kenya',
            'currency' => 'KES',
            'tax_rate' => 16.00,
            'tax_inclusive' => true,
            'is_main' => true,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@pharmacy.com',
            'password' => Hash::make('password'),
            'phone' => '+254700000000',
            'branch_id' => $branch->id,
            'status' => 'active',
            'is_owner' => true,
        ]);
        $user->assignRole('owner');

        // Create units
        $piece = Unit::create(['name' => 'Piece', 'short_name' => 'pc', 'is_active' => true]);
        Unit::create(['name' => 'Box', 'short_name' => 'box', 'base_unit_id' => $piece->id, 'conversion_factor' => 10, 'is_active' => true]);
        Unit::create(['name' => 'Strip', 'short_name' => 'strip', 'is_active' => true]);
        Unit::create(['name' => 'Bottle', 'short_name' => 'btl', 'is_active' => true]);
        Unit::create(['name' => 'Tube', 'short_name' => 'tube', 'is_active' => true]);

        // Create brands
        Brand::create(['name' => 'Generic', 'slug' => 'generic', 'is_active' => true]);
        Brand::create(['name' => 'GSK', 'slug' => 'gsk', 'is_active' => true]);
        Brand::create(['name' => 'Pfizer', 'slug' => 'pfizer', 'is_active' => true]);
        Brand::create(['name' => 'Novartis', 'slug' => 'novartis', 'is_active' => true]);
        Brand::create(['name' => 'Roche', 'slug' => 'roche', 'is_active' => true]);

        // Create categories
        $painRelief = Category::create(['name' => 'Pain Relief', 'slug' => 'pain-relief', 'is_active' => true]);
        $antibiotics = Category::create(['name' => 'Antibiotics', 'slug' => 'antibiotics', 'is_active' => true]);
        $vitamins = Category::create(['name' => 'Vitamins & Supplements', 'slug' => 'vitamins-supplements', 'is_active' => true]);
        $skinCare = Category::create(['name' => 'Skin Care', 'slug' => 'skin-care', 'is_active' => true]);
        $firstAid = Category::create(['name' => 'First Aid', 'slug' => 'first-aid', 'is_active' => true]);

        // Create sample products
        $products = [
            ['name' => 'Paracetamol 500mg', 'sku' => 'PARA500', 'barcode' => '1234567890123', 'category_id' => $painRelief->id, 'cost_price' => 50, 'selling_price' => 80, 'alert_quantity' => 100],
            ['name' => 'Ibuprofen 400mg', 'sku' => 'IBU400', 'barcode' => '1234567890124', 'category_id' => $painRelief->id, 'cost_price' => 80, 'selling_price' => 120, 'alert_quantity' => 50],
            ['name' => 'Amoxicillin 500mg', 'sku' => 'AMOX500', 'barcode' => '1234567890125', 'category_id' => $antibiotics->id, 'cost_price' => 150, 'selling_price' => 250, 'alert_quantity' => 30],
            ['name' => 'Vitamin C 1000mg', 'sku' => 'VITC1000', 'barcode' => '1234567890126', 'category_id' => $vitamins->id, 'cost_price' => 200, 'selling_price' => 350, 'alert_quantity' => 20],
            ['name' => 'Cetaphil Moisturizer', 'sku' => 'CETA100', 'barcode' => '1234567890127', 'category_id' => $skinCare->id, 'cost_price' => 800, 'selling_price' => 1200, 'alert_quantity' => 10],
            ['name' => 'Band-Aid Strips 100s', 'sku' => 'BAND100', 'barcode' => '1234567890128', 'category_id' => $firstAid->id, 'cost_price' => 300, 'selling_price' => 450, 'alert_quantity' => 15],
        ];

        foreach ($products as $productData) {
            $product = Product::create(array_merge($productData, [
                'slug' => \Illuminate\Support\Str::slug($productData['name']),
                'unit_id' => $piece->id,
                'is_active' => true,
                'track_expiry' => true,
            ]));

            Stock::create([
                'branch_id' => $branch->id,
                'product_id' => $product->id,
                'quantity' => rand(50, 200),
            ]);
        }

        // Create sample customers
        Customer::create([
            'name' => 'John Doe',
            'phone' => '+254711111111',
            'email' => 'john@example.com',
            'type' => 'regular',
            'is_active' => true,
        ]);

        Customer::create([
            'name' => 'Jane Smith',
            'phone' => '+254722222222',
            'email' => 'jane@example.com',
            'type' => 'corporate',
            'credit_limit' => 50000,
            'is_active' => true,
        ]);
    }
}
