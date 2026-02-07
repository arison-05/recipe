# Recipe Management Studio

A web-based recipe management system built with PHP, MySQL, and JavaScript.

## Features

- **User Authentication**: Register, login, and logout functionality
- **Recipe Management**: Add, edit, delete, and view recipes
- **Recipe Details**: 
  - Title, description, category
  - Prep time, cook time, servings, difficulty level
  - Ingredients with quantities and units
  - Step-by-step instructions
  - Recipe images
- **Rating System**: Users can rate recipes (1-5 stars) and write reviews
- **Search & Filter**: Search recipes by title/description and filter by category
- **User Dashboard**: View and manage your own recipes

## Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP
- **Database**: MySQL

## Installation & Setup

### Prerequisites
- XAMPP, WAMP, or any PHP development environment
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Steps

1. **Clone or download the project** to your web server directory (e.g., `htdocs` for XAMPP)

2. **Create the database**:
   - Open phpMyAdmin or MySQL command line
   - Create a new database named `recipe_studio`
   - Import the `database.sql` file to create tables

   OR run the SQL commands directly:
   ```sql
   mysql -u root -p < database.sql
   ```

3. **Configure database connection**:
   - Open `includes/config.php`
   - Update the database credentials if needed:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');        // Your MySQL username
     define('DB_PASS', '');            // Your MySQL password
     define('DB_NAME', 'recipe_studio');
     ```

4. **Set up uploads directory**:
   - Make sure the `uploads` folder has write permissions
   - On Linux/Mac: `chmod 755 uploads`

5. **Access the application**:
   - Open your browser
   - Navigate to: `http://localhost/recipe-studio/`

## Usage

### User Registration
1. Click "Register" in the navigation
2. Fill in username, email, password
3. Click "Register" to create account

### Adding a Recipe
1. Login to your account
2. Click "Add Recipe"
3. Fill in recipe details:
   - Title, category, description
   - Upload an image (optional)
   - Add prep time, cook time, servings, difficulty
   - Add ingredients (name, quantity, unit)
   - Add step-by-step instructions
4. Click "Add Recipe" to publish

### Rating a Recipe
1. View any recipe
2. Scroll to the rating section
3. Click on stars to select rating (1-5)
4. Optionally add a written review
5. Click "Submit Rating"

## Database Schema

### Tables
- **users**: User accounts
- **categories**: Recipe categories
- **recipes**: Recipe main information
- **ingredients**: Recipe ingredients
- **instructions**: Recipe cooking steps
- **ratings**: User ratings and reviews

## File Structure

```
recipe-studio/
├── css/
│   └── style.css           # Main stylesheet
├── includes/
│   ├── config.php          # Database configuration
│   └── functions.php       # Helper functions
├── uploads/                # Recipe images storage
├── index.php               # Home page (recipe listing)
├── register.php            # User registration
├── login.php               # User login
├── logout.php              # Logout handler
├── add_recipe.php          # Add new recipe
├── edit_recipe.php         # Edit existing recipe
├── view_recipe.php         # View recipe details
├── my_recipes.php          # User's recipes dashboard
└── database.sql            # Database schema
```

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention using prepared statements
- XSS prevention with `htmlspecialchars()`
- Session-based authentication
- User ownership verification for edit/delete operations

## Future Enhancements

- Advanced search with multiple filters
- Recipe favorites/bookmarks
- Social sharing features
- Print-friendly recipe view
- Nutritional information calculator
- Shopping list generator
- Recipe comments section
- Image gallery for recipes
- Email verification for registration
- Password reset functionality

## Credits

Developed as a BCA 4th Semester Project at Tribhuvan University

## License

This project is for educational purposes.
