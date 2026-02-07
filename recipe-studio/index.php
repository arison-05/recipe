<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Build query
$query = "SELECT r.*, u.username, c.category_name,
          COALESCE(AVG(rt.rating), 0) as avg_rating,
          COUNT(DISTINCT rt.rating_id) as rating_count
          FROM recipes r
          LEFT JOIN users u ON r.user_id = u.user_id
          LEFT JOIN categories c ON r.category_id = c.category_id
          LEFT JOIN ratings rt ON r.recipe_id = rt.recipe_id
          WHERE 1=1";

if ($search) {
    $query .= " AND (r.title LIKE '%$search%' OR r.description LIKE '%$search%')";
}

if ($category > 0) {
    $query .= " AND r.category_id = $category";
}

$query .= " GROUP BY r.recipe_id ORDER BY r.created_at DESC";

$recipes = $conn->query($query);

// Get categories for filter
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recipe Studio - Home</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <nav>
                <h1>🍳 Recipe Studio</h1>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="add_recipe.php">Add Recipe</a></li>
                        <li><a href="my_recipes.php">My Recipes</a></li>
                        <li><a href="logout.php">Logout (<?php echo getCurrentUsername(); ?>)</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <?php if ($flash): ?>
            <div class="flash-message flash-<?php echo $flash['type']; ?>">
                <?php echo $flash['message']; ?>
            </div>
        <?php endif; ?>

        <div class="search-section">
            <h2>Find Recipes</h2>
            <form method="GET" action="" class="search-form">
                <input type="text" name="search" placeholder="Search recipes..." 
                       class="search-input" value="<?php echo htmlspecialchars($search); ?>">
                
                <select name="category">
                    <option value="0">All Categories</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?php echo $cat['category_id']; ?>" 
                                <?php echo $category == $cat['category_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                
                <button type="submit" class="btn btn-primary">Search</button>
            </form>
        </div>

        <h2>All Recipes</h2>
        
        <?php if ($recipes->num_rows > 0): ?>
            <div class="recipes-grid">
                <?php while ($recipe = $recipes->fetch_assoc()): ?>
                    <div class="recipe-card">
                        <?php if ($recipe['image_path']): ?>
                            <img src="<?php echo htmlspecialchars($recipe['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($recipe['title']); ?>" 
                                 class="recipe-image">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/300x200?text=No+Image" 
                                 alt="No image" class="recipe-image">
                        <?php endif; ?>
                        
                        <div class="recipe-content">
                            <h3 class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></h3>
                            
                            <div class="recipe-meta">
                                <span>👤 <?php echo htmlspecialchars($recipe['username']); ?></span>
                                <span>📁 <?php echo htmlspecialchars($recipe['category_name']); ?></span>
                            </div>
                            
                            <div class="recipe-meta">
                                <?php if ($recipe['prep_time']): ?>
                                    <span>⏱️ Prep: <?php echo $recipe['prep_time']; ?> min</span>
                                <?php endif; ?>
                                <?php if ($recipe['cook_time']): ?>
                                    <span>🔥 Cook: <?php echo $recipe['cook_time']; ?> min</span>
                                <?php endif; ?>
                            </div>
                            
                            <p class="recipe-description">
                                <?php echo substr(htmlspecialchars($recipe['description']), 0, 100) . '...'; ?>
                            </p>
                            
                            <div class="rating">
                                ⭐ <?php echo number_format($recipe['avg_rating'], 1); ?> 
                                (<?php echo $recipe['rating_count']; ?> ratings)
                            </div>
                            
                            <a href="view_recipe.php?id=<?php echo $recipe['recipe_id']; ?>" 
                               class="btn btn-primary" style="display: inline-block; margin-top: 1rem; text-decoration: none;">
                                View Recipe
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 2rem;">No recipes found. 
                <?php if (isLoggedIn()): ?>
                    <a href="add_recipe.php">Add the first recipe!</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
