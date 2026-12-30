<?php

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Filter & sort parameters
$search      = isset($_GET['search'])   ? trim($_GET['search']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$in_stock    = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';
$sort        = $_GET['sort'] ?? 'newest';

// Sorting order
switch ($sort) {
    case 'price_asc':
        $order_by = 'p.price ASC, p.id DESC';
        break;
    case 'price_desc':
        $order_by = 'p.price DESC, p.id DESC';
        break;
    case 'name_asc':
        $order_by = 'p.name ASC';
        break;
    case 'newest':
    default:
        $sort     = 'newest';
        $order_by = 'p.id DESC';
        break;
}

// Build & run products query
$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE 1=1";
$params = [];
$types  = '';

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}
if ($category_id > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
    $types   .= 'i';
}
if ($in_stock) {
    $sql .= " AND p.stock > 0";
}

$sql .= " ORDER BY " . $order_by;

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

// Categories sidebar/filter
$categories_res = $conn->query(
    "SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.name"
);
$categories = [];
$active_category_name = '';
$all_count = 0;
while ($cat = $categories_res->fetch_assoc()) {
    $categories[] = $cat;
    $all_count += (int)$cat['product_count'];
    if ((int)$cat['id'] === $category_id) {
        $active_category_name = $cat['name'];
    }
}

function catalog_url($overrides = [])
{
    global $search, $category_id, $in_stock, $sort;
    $query = [
        'search'   => $search,
        'category' => $category_id > 0 ? $category_id : '',
        'in_stock' => $in_stock ? '1' : '',
        'sort'     => $sort !== 'newest' ? $sort : '',
    ];
    foreach ($overrides as $k => $v) {
        $query[$k] = $v;
    }
    $clean = array_filter($query, function ($val) {
        return $val !== '' && $val !== null && $val !== 0;
    });
    return 'products.php' . (!empty($clean) ? '?' . http_build_query($clean) : '');
}

$has_filters = ($search !== '' || $category_id > 0 || $in_stock || $sort !== 'newest');

$page_title = $active_category_name !== '' ? $active_category_name : 'Shop Products';
include 'includes/header.php';
?>

<!-- Breadcrumb -->
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php">Home</a>
    <span>/</span>
    <?php if ($active_category_name !== ''): ?>
        <a href="products.php">Shop</a>
        <span>/</span>
        <span class="current"><?php echo e($active_category_name); ?></span>
    <?php else: ?>
        <span class="current">Shop</span>
    <?php endif; ?>
</nav>

<!-- Catalog Header -->
<div class="catalog-header">
    <div>
        <h1 class="page-title">
            <?php echo $active_category_name !== '' ? e($active_category_name) : 'All Products'; ?>
        </h1>
        <p class="catalog-subtitle">
            Showing <strong><?php echo (int)$products->num_rows; ?></strong>
            <?php echo $products->num_rows === 1 ? 'product' : 'products'; ?>
            <?php if ($search !== ''): ?>
                for &ldquo;<strong><?php echo e($search); ?></strong>&rdquo;
            <?php endif; ?>
        </p>
    </div>

    <!-- Sort + In-Stock Controls -->
    <form method="get" action="products.php" class="catalog-controls" id="catalogControlsForm">
        <?php if ($search !== ''): ?>
            <input type="hidden" name="search" value="<?php echo e($search); ?>">
        <?php endif; ?>
        <?php if ($category_id > 0): ?>
            <input type="hidden" name="category" value="<?php echo (int)$category_id; ?>">
        <?php endif; ?>

        <label class="toggle-pill">
            <input type="checkbox" name="in_stock" value="1" <?php echo $in_stock ? 'checked' : ''; ?>
                   onchange="this.form.submit()">
            <span>In Stock Only</span>
        </label>

        <div class="sort-wrap">
            <label for="sortSelect" class="sr-only">Sort products</label>
            <select name="sort" id="sortSelect" onchange="this.form.submit()">
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Sort: Newest Arrivals</option>
                <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
            </select>
        </div>
    </form>
</div>

<!-- SEARCH + CATEGORY FILTER BAR -->
<div id="categories" class="shop-toolbar">
    <form method="get" action="products.php" class="search-form">
        <?php if ($category_id > 0): ?>
            <input type="hidden" name="category" value="<?php echo (int)$category_id; ?>">
        <?php endif; ?>
        <?php if ($in_stock): ?>
            <input type="hidden" name="in_stock" value="1">
        <?php endif; ?>
        <?php if ($sort !== 'newest'): ?>
            <input type="hidden" name="sort" value="<?php echo e($sort); ?>">
        <?php endif; ?>

        <input type="text" name="search" placeholder="Search by name or keyword..."
               value="<?php echo e($search); ?>">
        <button type="submit" class="btn">Search</button>
    </form>

    <div class="category-filter">
        <a href="<?php echo e(catalog_url(['category' => ''])); ?>"
           class="filter-chip <?php echo $category_id === 0 ? 'active' : ''; ?>">
            All <span class="chip-count"><?php echo $all_count; ?></span>
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?php echo e(catalog_url(['category' => (int)$cat['id']])); ?>"
               class="filter-chip <?php echo $category_id === (int)$cat['id'] ? 'active' : ''; ?>">
                <?php echo e($cat['name']); ?>
                <span class="chip-count"><?php echo (int)$cat['product_count']; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($has_filters): ?>
    <div class="active-filters">
        <span class="active-filters-label">Active filters:</span>
        <?php if ($search !== ''): ?>
            <a href="<?php echo e(catalog_url(['search' => ''])); ?>" class="active-tag">
                Search: <?php echo e($search); ?> &times;
            </a>
        <?php endif; ?>
        <?php if ($active_category_name !== ''): ?>
            <a href="<?php echo e(catalog_url(['category' => ''])); ?>" class="active-tag">
                Category: <?php echo e($active_category_name); ?> &times;
            </a>
        <?php endif; ?>
        <?php if ($in_stock): ?>
            <a href="<?php echo e(catalog_url(['in_stock' => ''])); ?>" class="active-tag">
                In Stock Only &times;
            </a>
        <?php endif; ?>
        <a href="products.php" class="clear-all-link">Reset all</a>
    </div>
<?php endif; ?>

<!-- PRODUCT GRID -->
<?php if ($products->num_rows === 0): ?>
    <div class="empty-state-card">
        <h3>No matching products found</h3>
        <p>We couldn't find any products matching your current search or filter selection.</p>
        <a href="products.php" class="btn">View All Products</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php while ($product = $products->fetch_assoc()): ?>
            <?php render_product_card($product); ?>
        <?php endwhile; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
