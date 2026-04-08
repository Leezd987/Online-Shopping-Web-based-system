<?php
// includes/base.php - Reusable functions for product filtering

/**
 * Get filtered and sorted products with pagination
 */
function getFilteredProducts($pdo, $params) {
    $search = $params['search'] ?? '';
    $category = $params['category'] ?? '';
    $min_price = $params['min_price'] ?? '';
    $max_price = $params['max_price'] ?? '';
    $sort = $params['sort'] ?? 'name_asc';
    $page = $params['page'] ?? 1;
    $per_page = $params['per_page'] ?? 12;
    $offset = ($page - 1) * $per_page;
    $show_out_of_stock = $params['show_out_of_stock'] ?? false;
    
    // Build query
    $sql = "SELECT p.*, c.name as category_name 
            FROM product p 
            LEFT JOIN category c ON p.category_id = c.id";
    $where = [];
    $query_params = [];
    
    // Stock filter
    if (!$show_out_of_stock) {
        $where[] = "p.stock_quantity > 0";
    }
    
    // Search filter
    if (!empty($search)) {
        $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $query_params[] = "%$search%";
        $query_params[] = "%$search%";
    }
    
    // Category filter
    if (!empty($category)) {
        $where[] = "p.category_id = ?";
        $query_params[] = $category;
    }
    
    // Price range filter
    if (!empty($min_price) && is_numeric($min_price)) {
        $where[] = "p.price >= ?";
        $query_params[] = (float)$min_price;
    }
    
    if (!empty($max_price) && is_numeric($max_price)) {
        $where[] = "p.price <= ?";
        $query_params[] = (float)$max_price;
    }
    
    // Apply WHERE clause
    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    
    // Sorting
    switch ($sort) {
        case 'price_asc': $sql .= " ORDER BY p.price ASC"; break;
        case 'price_desc': $sql .= " ORDER BY p.price DESC"; break;
        case 'name_desc': $sql .= " ORDER BY p.name DESC"; break;
        case 'id_asc': $sql .= " ORDER BY p.id ASC"; break;
        case 'id_desc': $sql .= " ORDER BY p.id DESC"; break;
        case 'stock_asc': $sql .= " ORDER BY p.stock_quantity ASC"; break;
        case 'stock_desc': $sql .= " ORDER BY p.stock_quantity DESC"; break;
        case 'name_asc':
        default: $sql .= " ORDER BY p.name ASC"; break;
    }
    
    // Get total count
    $count_sql = str_replace("SELECT p.*, c.name as category_name", "SELECT COUNT(*)", $sql);
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($query_params);
    $total = $count_stmt->fetchColumn();
    
    // Add pagination
    $sql .= " LIMIT ? OFFSET ?";
    $query_params[] = $per_page;
    $query_params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($query_params);
    $products = $stmt->fetchAll();
    
    return [
        'products' => $products,
        'total' => $total,
        'total_pages' => ceil($total / $per_page),
        'current_page' => $page
    ];
}

/**
 * Get all categories (with product count option)
 */
function getAllCategories($pdo, $with_count = false) {
    if ($with_count) {
        $stmt = $pdo->query("SELECT c.*, COUNT(p.id) as product_count 
                             FROM category c 
                             LEFT JOIN product p ON c.id = p.category_id 
                             GROUP BY c.id 
                             ORDER BY c.name");
    } else {
        $stmt = $pdo->query("SELECT * FROM category ORDER BY name");
    }
    return $stmt->fetchAll();
}

/**
 * Generate sort options dropdown HTML
 */
function getSortOptions($current_sort, $name = 'sort') {
    $options = [
        'name_asc' => 'Name (A-Z)',
        'name_desc' => 'Name (Z-A)',
        'price_asc' => 'Price (Low to High)',
        'price_desc' => 'Price (High to Low)'
    ];
    
    $html = "<select name='$name' class='form-control'>";
    foreach ($options as $value => $label) {
        $selected = ($current_sort == $value) ? 'selected' : '';
        $html .= "<option value='$value' $selected>$label</option>";
    }
    $html .= "</select>";
    return $html;
}

/**
 * Generate pagination HTML
 */
function getPagination($current_page, $total_pages, $params) {
    if ($total_pages <= 1) return '';
    
    $html = '<div class="pagination">';
    
    if ($current_page > 1) {
        $params['page'] = $current_page - 1;
        $html .= '<a href="?' . http_build_query($params) . '" class="page-link">&laquo; Previous</a>';
    }
    
    for ($i = 1; $i <= $total_pages; $i++) {
        $params['page'] = $i;
        $active = $i == $current_page ? 'active' : '';
        $html .= '<a href="?' . http_build_query($params) . '" class="page-link ' . $active . '">' . $i . '</a>';
    }
    
    if ($current_page < $total_pages) {
        $params['page'] = $current_page + 1;
        $html .= '<a href="?' . http_build_query($params) . '" class="page-link">Next &raquo;</a>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Format price
 */
function formatPrice($price) {
    return 'RM ' . number_format($price, 2);
}

/**
 * Get stock status with CSS class
 */
function getStockStatus($stock) {
    if ($stock > 10) {
        return ['class' => 'stock-in-stock', 'text' => 'In Stock', 'color' => '#28a745'];
    } elseif ($stock > 0) {
        return ['class' => 'stock-low', 'text' => "Only $stock left", 'color' => '#ffc107'];
    } else {
        return ['class' => 'stock-out', 'text' => 'Out of Stock', 'color' => '#dc3545'];
    }
}

/**
 * Get sort options for admin (includes ID and stock sorting)
 */
function getAdminSortOptions($current_sort, $name = 'sort') {
    $options = [
        'id_desc' => 'ID (Newest First)',
        'id_asc' => 'ID (Oldest First)',
        'name_asc' => 'Name (A-Z)',
        'name_desc' => 'Name (Z-A)',
        'price_asc' => 'Price (Low to High)',
        'price_desc' => 'Price (High to Low)',
        'stock_asc' => 'Stock (Low to High)',
        'stock_desc' => 'Stock (High to Low)'
    ];
    
    $html = "<select name='$name' class='form-control'>";
    foreach ($options as $value => $label) {
        $selected = ($current_sort == $value) ? 'selected' : '';
        $html .= "<option value='$value' $selected>$label</option>";
    }
    $html .= "</select>";
    return $html;
}

/**
 * Generate related products slider
 */
function renderProductSlider($products, $title = 'Related Products') {
    if (empty($products)) {
        return '';
    }
    
    $html = '<div class="product-slider-section">';
    $html .= '<h2 class="section-title">' . htmlspecialchars($title) . '</h2>';
    $html .= '<div class="slider-wrapper">';
    $html .= '<button class="slider-btn prev-btn" onclick="slideProducts(-1, this)">❮</button>';
    $html .= '<div class="product-slider-container">';
    
    foreach ($products as $product) {
        $html .= '<div class="product-slide">';
        $html .= '<div class="related-card">';
        
        if (!empty($product['image_url'])) {
            $html .= '<img src="assets/uploads/products/' . htmlspecialchars($product['image_url']) . '" 
                           alt="' . htmlspecialchars($product['name']) . '">';
        }
        
        $html .= '<h4>' . htmlspecialchars($product['name']) . '</h4>';
        $html .= '<p class="related-price">RM ' . number_format($product['price'], 2) . '</p>';
        $html .= '<a href="product-detail.php?id=' . $product['id'] . '" class="btn-view">View</a>';
        $html .= '</div>';
        $html .= '</div>';
    }
    
    $html .= '</div>';
    $html .= '<button class="slider-btn next-btn" onclick="slideProducts(1, this)">❯</button>';
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}