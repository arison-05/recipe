<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

requireLogin();

$user_id = getCurrentUserId();

// Handle delete
if (isset($_GET['delete'])) {
    $recipe_id = intval($_GET['delete']);
    
    // Verify ownership
    $stmt = $conn->prepare("SELECT user_id FROM recipes WHERE recipe_id = ?");
    $stmt->bind_param("i", $recipe_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $recipe = $result->fetch_assoc();
        if ($recipe['user_id'] == $user_id) {
            $conn->query("DELETE FROM recipes WHERE recipe_id = $recipe_id");
            setFlashMessage("Recipe deleted successfully!");
        }
    }
    $stmt->close();
    header('Location: my_recipes.php');
    exit();
}

// Get user's recipes
$query = "SELECT r.*, c.category_name,
          COALESCE(AVG(rt.rating), 0) as avg_rating,
          COUNT(DISTINCT rt.rating_id) as rating_count
          FROM recipes r
          LEFT JOIN categories c ON r.category_id = c.category_id
          LEFT JOIN ratings rt ON r.recipe_id = rt.recipe_id
          WHERE r.user_id = $user_id
          GROUP BY r.recipe_id
          ORDER BY r.created_at DESC";

$recipes = $conn->query($query);

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Recipes - Recipe Studio</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <nav>
                <h1>🍳 Recipe Studio</h1>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="add_recipe.php">Add Recipe</a></li>
                    <li><a href="my_recipes.php">My Recipes</a></li>
                    <li><a href="logout.php">Logout</a></li>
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

        <h2>My Recipes</h2>
        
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
                                <span>📁 <?php echo htmlspecialchars($recipe['category_name']); ?></span>
                                <span>📅 <?php echo date('M d, Y', strtotime($recipe['created_at'])); ?></span>
                            </div>
                            
                            <div class="rating">
                                ⭐ <?php echo number_format($recipe['avg_rating'], 1); ?> 
                                (<?php echo $recipe['rating_count']; ?> ratings)
                            </div>
                            
                            <div style="margin-top: 1rem; display: flex; gap: 0.5rem;">
                                <a href="view_recipe.php?id=<?php echo $recipe['recipe_id']; ?>" 
                                   class="btn btn-primary" style="text-decoration: none; flex: 1; text-align: center;">
                                    View
                                </a>
                                <a href="edit_recipe.php?id=<?php echo $recipe['recipe_id']; ?>" 
                                   class="btn btn-secondary" style="text-decoration: none; flex: 1; text-align: center;">
                                    Edit
                                </a>
                                <a href="?delete=<?php echo $recipe['recipe_id']; ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this recipe?')"
                                   style="text-decoration: none; flex: 1; text-align: center;">
                                    Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 2rem;">
                You haven't added any recipes yet. 
                <a href="add_recipe.php">Add your first recipe!</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
