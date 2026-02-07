<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$recipe_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($recipe_id === 0) {
    header('Location: index.php');
    exit();
}

// Get recipe details
$stmt = $conn->prepare("SELECT r.*, u.username, c.category_name,
                       COALESCE(AVG(rt.rating), 0) as avg_rating,
                       COUNT(DISTINCT rt.rating_id) as rating_count
                       FROM recipes r
                       LEFT JOIN users u ON r.user_id = u.user_id
                       LEFT JOIN categories c ON r.category_id = c.category_id
                       LEFT JOIN ratings rt ON r.recipe_id = rt.recipe_id
                       WHERE r.recipe_id = ?
                       GROUP BY r.recipe_id");
$stmt->bind_param("i", $recipe_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: index.php');
    exit();
}

$recipe = $result->fetch_assoc();
$stmt->close();

// Get ingredients
$ingredients = $conn->query("SELECT * FROM ingredients WHERE recipe_id = $recipe_id");

// Get instructions
$instructions = $conn->query("SELECT * FROM instructions WHERE recipe_id = $recipe_id ORDER BY step_number");

// Get user's rating if logged in
$user_rating = null;
if (isLoggedIn()) {
    $user_id = getCurrentUserId();
    $stmt = $conn->prepare("SELECT rating, review FROM ratings WHERE recipe_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $recipe_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user_rating = $result->fetch_assoc();
    }
    $stmt->close();
}

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $rating = intval($_POST['rating']);
    $review = sanitize($_POST['review']);
    $user_id = getCurrentUserId();
    
    if ($rating >= 1 && $rating <= 5) {
        $stmt = $conn->prepare("INSERT INTO ratings (recipe_id, user_id, rating, review) 
                               VALUES (?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE rating = ?, review = ?");
        $stmt->bind_param("iiisis", $recipe_id, $user_id, $rating, $review, $rating, $review);
        
        if ($stmt->execute()) {
            setFlashMessage("Rating submitted successfully!");
            header('Location: view_recipe.php?id=' . $recipe_id);
            exit();
        }
        $stmt->close();
    }
}

// Get all ratings
$ratings = $conn->query("SELECT r.*, u.username FROM ratings r 
                        LEFT JOIN users u ON r.user_id = u.user_id 
                        WHERE r.recipe_id = $recipe_id 
                        ORDER BY r.created_at DESC");

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($recipe['title']); ?> - Recipe Studio</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .rating-section {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 2rem 0;
        }
        .star-rating {
            font-size: 2rem;
            color: #ddd;
            cursor: pointer;
        }
        .star-rating .star.active {
            color: #ffc107;
        }
        .reviews {
            margin-top: 2rem;
        }
        .review-item {
            background: white;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 5px;
            border-left: 4px solid #667eea;
        }
    </style>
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
                        <li><a href="logout.php">Logout</a></li>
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

        <div class="recipe-detail">
            <div class="recipe-header">
                <h1><?php echo htmlspecialchars($recipe['title']); ?></h1>
                <p>By <?php echo htmlspecialchars($recipe['username']); ?> | 
                   <?php echo htmlspecialchars($recipe['category_name']); ?></p>
                <div class="rating">
                    ⭐ <?php echo number_format($recipe['avg_rating'], 1); ?> 
                    (<?php echo $recipe['rating_count']; ?> ratings)
                </div>
            </div>

            <?php if ($recipe['image_path']): ?>
                <img src="<?php echo htmlspecialchars($recipe['image_path']); ?>" 
                     alt="<?php echo htmlspecialchars($recipe['title']); ?>" 
                     class="recipe-detail-image">
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin: 1.5rem 0;">
                <?php if ($recipe['prep_time']): ?>
                    <div><strong>⏱️ Prep Time:</strong><br><?php echo $recipe['prep_time']; ?> min</div>
                <?php endif; ?>
                <?php if ($recipe['cook_time']): ?>
                    <div><strong>🔥 Cook Time:</strong><br><?php echo $recipe['cook_time']; ?> min</div>
                <?php endif; ?>
                <?php if ($recipe['servings']): ?>
                    <div><strong>🍽️ Servings:</strong><br><?php echo $recipe['servings']; ?></div>
                <?php endif; ?>
                <?php if ($recipe['difficulty']): ?>
                    <div><strong>📊 Difficulty:</strong><br><?php echo $recipe['difficulty']; ?></div>
                <?php endif; ?>
            </div>

            <h3>Description</h3>
            <p><?php echo nl2br(htmlspecialchars($recipe['description'])); ?></p>

            <h3>Ingredients</h3>
            <ul class="ingredients-list">
                <?php while ($ingredient = $ingredients->fetch_assoc()): ?>
                    <li>
                        <?php 
                        echo htmlspecialchars($ingredient['quantity']) . ' ';
                        echo htmlspecialchars($ingredient['unit']) . ' ';
                        echo htmlspecialchars($ingredient['ingredient_name']);
                        ?>
                    </li>
                <?php endwhile; ?>
            </ul>

            <h3>Instructions</h3>
            <ol class="instructions-list">
                <?php while ($instruction = $instructions->fetch_assoc()): ?>
                    <li><?php echo nl2br(htmlspecialchars($instruction['instruction_text'])); ?></li>
                <?php endwhile; ?>
            </ol>

            <?php if (isLoggedIn()): ?>
                <div class="rating-section">
                    <h3>Rate This Recipe</h3>
                    <form method="POST" action="">
                        <div class="star-rating" id="starRating">
                            <span class="star" data-rating="1">★</span>
                            <span class="star" data-rating="2">★</span>
                            <span class="star" data-rating="3">★</span>
                            <span class="star" data-rating="4">★</span>
                            <span class="star" data-rating="5">★</span>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" value="<?php echo $user_rating['rating'] ?? 0; ?>">
                        
                        <div class="form-group" style="margin-top: 1rem;">
                            <label for="review">Your Review (optional):</label>
                            <textarea name="review" id="review"><?php echo $user_rating['review'] ?? ''; ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Submit Rating</button>
                    </form>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 1rem; background: #f9f9f9; border-radius: 5px;">
                    <a href="login.php">Login</a> to rate this recipe
                </p>
            <?php endif; ?>

            <?php if ($ratings->num_rows > 0): ?>
                <div class="reviews">
                    <h3>Reviews</h3>
                    <?php while ($rating = $ratings->fetch_assoc()): ?>
                        <div class="review-item">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <strong><?php echo htmlspecialchars($rating['username']); ?></strong>
                                <span style="color: #ffc107;">
                                    <?php echo str_repeat('★', $rating['rating']) . str_repeat('☆', 5 - $rating['rating']); ?>
                                </span>
                            </div>
                            <?php if ($rating['review']): ?>
                                <p style="margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($rating['review'])); ?></p>
                            <?php endif; ?>
                            <small style="color: #666;">
                                <?php echo date('M d, Y', strtotime($rating['created_at'])); ?>
                            </small>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('ratingInput');
        const currentRating = parseInt(ratingInput.value) || 0;

        // Set initial rating
        if (currentRating > 0) {
            updateStars(currentRating);
        }

        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                ratingInput.value = rating;
                updateStars(rating);
            });

            star.addEventListener('mouseenter', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                updateStars(rating);
            });
        });

        document.getElementById('starRating').addEventListener('mouseleave', function() {
            const currentValue = parseInt(ratingInput.value) || 0;
            updateStars(currentValue);
        });

        function updateStars(rating) {
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
        }
    </script>
</body>
</html>
