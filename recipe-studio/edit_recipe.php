<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

requireLogin();

$recipe_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = getCurrentUserId();

if ($recipe_id === 0) {
    header('Location: my_recipes.php');
    exit();
}

// Verify ownership
$stmt = $conn->prepare("SELECT * FROM recipes WHERE recipe_id = ? AND user_id = ?");
$stmt->bind_param("ii", $recipe_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: my_recipes.php');
    exit();
}

$recipe = $result->fetch_assoc();
$stmt->close();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category_id = intval($_POST['category_id']);
    $prep_time = intval($_POST['prep_time']);
    $cook_time = intval($_POST['cook_time']);
    $servings = intval($_POST['servings']);
    $difficulty = sanitize($_POST['difficulty']);
    
    $ingredients = $_POST['ingredients'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    $units = $_POST['units'] ?? [];
    $instructions = $_POST['instructions'] ?? [];
    
    if (empty($title)) {
        $errors[] = "Title is required";
    }
    
    // Handle image upload
    $image_path = $recipe['image_path'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = 'uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Delete old image
                if ($image_path && file_exists($image_path)) {
                    unlink($image_path);
                }
                $image_path = $upload_path;
            }
        }
    }
    
    if (empty($errors)) {
        $conn->begin_transaction();
        
        try {
            // Update recipe
            $stmt = $conn->prepare("UPDATE recipes SET category_id = ?, title = ?, description = ?, prep_time = ?, cook_time = ?, servings = ?, difficulty = ?, image_path = ? WHERE recipe_id = ?");
            $stmt->bind_param("issiiissi", $category_id, $title, $description, $prep_time, $cook_time, $servings, $difficulty, $image_path, $recipe_id);
            $stmt->execute();
            $stmt->close();
            
            // Delete old ingredients and instructions
            $conn->query("DELETE FROM ingredients WHERE recipe_id = $recipe_id");
            $conn->query("DELETE FROM instructions WHERE recipe_id = $recipe_id");
            
            // Insert new ingredients
            $stmt = $conn->prepare("INSERT INTO ingredients (recipe_id, ingredient_name, quantity, unit) VALUES (?, ?, ?, ?)");
            foreach ($ingredients as $index => $ingredient) {
                if (!empty($ingredient)) {
                    $quantity = $quantities[$index] ?? '';
                    $unit = $units[$index] ?? '';
                    $stmt->bind_param("isss", $recipe_id, $ingredient, $quantity, $unit);
                    $stmt->execute();
                }
            }
            $stmt->close();
            
            // Insert new instructions
            $stmt = $conn->prepare("INSERT INTO instructions (recipe_id, step_number, instruction_text) VALUES (?, ?, ?)");
            foreach ($instructions as $index => $instruction) {
                if (!empty($instruction)) {
                    $step = $index + 1;
                    $stmt->bind_param("iis", $recipe_id, $step, $instruction);
                    $stmt->execute();
                }
            }
            $stmt->close();
            
            $conn->commit();
            setFlashMessage("Recipe updated successfully!");
            header('Location: view_recipe.php?id=' . $recipe_id);
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Failed to update recipe. Please try again.";
        }
    }
}

// Get current ingredients
$ingredients_data = $conn->query("SELECT * FROM ingredients WHERE recipe_id = $recipe_id");

// Get current instructions
$instructions_data = $conn->query("SELECT * FROM instructions WHERE recipe_id = $recipe_id ORDER BY step_number");

// Get categories
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Recipe - Recipe Studio</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .ingredient-row, .instruction-row {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        .ingredient-row input {
            flex: 1;
        }
        .add-btn {
            background-color: #28a745;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 0.5rem;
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
                    <li><a href="my_recipes.php">My Recipes</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="form-container" style="max-width: 800px;">
            <h2>Edit Recipe</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="flash-message flash-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Recipe Title:</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo htmlspecialchars($recipe['title']); ?>">
                </div>

                <div class="form-group">
                    <label for="category_id">Category:</label>
                    <select id="category_id" name="category_id" required>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['category_id']; ?>"
                                    <?php echo $cat['category_id'] == $recipe['category_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description" required><?php echo htmlspecialchars($recipe['description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Recipe Image:</label>
                    <?php if ($recipe['image_path']): ?>
                        <img src="<?php echo htmlspecialchars($recipe['image_path']); ?>" 
                             alt="Current image" style="max-width: 200px; display: block; margin-bottom: 0.5rem;">
                    <?php endif; ?>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>

                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;">
                    <div class="form-group">
                        <label for="prep_time">Prep Time (min):</label>
                        <input type="number" id="prep_time" name="prep_time" min="0" 
                               value="<?php echo $recipe['prep_time']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="cook_time">Cook Time (min):</label>
                        <input type="number" id="cook_time" name="cook_time" min="0" 
                               value="<?php echo $recipe['cook_time']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="servings">Servings:</label>
                        <input type="number" id="servings" name="servings" min="1" 
                               value="<?php echo $recipe['servings']; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="difficulty">Difficulty:</label>
                    <select id="difficulty" name="difficulty">
                        <option value="Easy" <?php echo $recipe['difficulty'] == 'Easy' ? 'selected' : ''; ?>>Easy</option>
                        <option value="Medium" <?php echo $recipe['difficulty'] == 'Medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="Hard" <?php echo $recipe['difficulty'] == 'Hard' ? 'selected' : ''; ?>>Hard</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Ingredients:</label>
                    <div id="ingredients-container">
                        <?php while ($ing = $ingredients_data->fetch_assoc()): ?>
                            <div class="ingredient-row">
                                <input type="text" name="ingredients[]" placeholder="Ingredient name" 
                                       value="<?php echo htmlspecialchars($ing['ingredient_name']); ?>" required>
                                <input type="text" name="quantities[]" placeholder="Quantity" 
                                       value="<?php echo htmlspecialchars($ing['quantity']); ?>" style="width: 100px;">
                                <input type="text" name="units[]" placeholder="Unit" 
                                       value="<?php echo htmlspecialchars($ing['unit']); ?>" style="width: 100px;">
                            </div>
                        <?php endwhile; ?>
                    </div>
                    <button type="button" class="add-btn" onclick="addIngredient()">+ Add Ingredient</button>
                </div>

                <div class="form-group">
                    <label>Instructions:</label>
                    <div id="instructions-container">
                        <?php while ($inst = $instructions_data->fetch_assoc()): ?>
                            <div class="instruction-row">
                                <textarea name="instructions[]" placeholder="Step <?php echo $inst['step_number']; ?>" required><?php echo htmlspecialchars($inst['instruction_text']); ?></textarea>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    <button type="button" class="add-btn" onclick="addInstruction()">+ Add Step</button>
                </div>

                <button type="submit" class="btn btn-primary">Update Recipe</button>
                <a href="my_recipes.php" class="btn btn-secondary" style="text-decoration: none; display: inline-block; margin-left: 0.5rem;">Cancel</a>
            </form>
        </div>
    </div>

    <script>
        function addIngredient() {
            const container = document.getElementById('ingredients-container');
            const row = document.createElement('div');
            row.className = 'ingredient-row';
            row.innerHTML = `
                <input type="text" name="ingredients[]" placeholder="Ingredient name">
                <input type="text" name="quantities[]" placeholder="Quantity" style="width: 100px;">
                <input type="text" name="units[]" placeholder="Unit" style="width: 100px;">
            `;
            container.appendChild(row);
        }

        function addInstruction() {
            const container = document.getElementById('instructions-container');
            const stepNum = container.children.length + 1;
            const row = document.createElement('div');
            row.className = 'instruction-row';
            row.innerHTML = `<textarea name="instructions[]" placeholder="Step ${stepNum}"></textarea>`;
            container.appendChild(row);
        }
    </script>
</body>
</html>
