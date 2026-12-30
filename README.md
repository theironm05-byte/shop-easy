# ShopEasy — E-Commerce Store & Recommendation System

A full-featured online store built with **PHP, MySQL, HTML, CSS, and JavaScript**, featuring a **User-Based Collaborative Filtering Recommendation System** using simple, explainable mathematical formulas without external Machine Learning libraries.

---

## Key Features

### Storefront & Customer Experience
- **Home Page (`index.php`):** Hero spotlight, category cards, **Recommended For You** section, featured arrivals, promotional banners, and best-value picks.
- **Product Catalog (`products.php`):** Search by keyword, filter by category and stock status, sort by newest/price/name, and display 12 items by default with **Show More (+12)** / **Show All** controls.
- **Product Details (`product-details.php`):** Product gallery, live stock indicator, quantity stepper, wishlist toggle, customer reviews, and **You May Also Like** personalized recommendations.
- **Shopping Cart & Checkout (`cart.php`, `checkout.php`, `order-confirmation.php`):** Session-based cart, transactional order placement (`orders` + `order_details`), automatic stock deduction, and Cash on Delivery flow.
- **Customer Account & Wishlist (`account.php`, `orders.php`):** Profile overview, order history, and a per-user **My Wishlist** section synced with MySQL.

### Admin Panel (`/admin`)
- Dashboard overview (`admin/index.php`)
- Product management: list, add, edit, delete (`admin/products.php`, `admin/add-product.php`, `admin/edit-product.php`, `admin/delete-product.php`)
- Category management (`admin/categories.php`)
- Order management & status updates (`admin/orders.php`)
- Customer list (`admin/customers.php`)

---

## Recommendation System (User-Based Collaborative Filtering)

Implemented in `includes/recommendation.php` and tracked via `recommendation-tracker.php` using a single table: `user_product_interactions`.

### Interaction Weights
| Interaction | Weight | Where Tracked |
|---|---:|---|
| **View** | `1` | Opening `product-details.php` |
| **Favorite (Wishlist)** | `3` | Clicking the heart button (`js/script.js` → `recommendation-tracker.php`) |
| **Review** | `4` | Submitting a review on `product-details.php` |
| **Purchase** | `5` | Completing checkout in `checkout.php` |

### Three Mathematical Steps

1. **User-Product Scores**
   Sum the weights of all interactions between each user and each product:
   $$\text{Score}(u, p) = \sum \text{Weight}(\text{interaction})$$

2. **User Similarity (Cosine Similarity)**
   Compare users based on their product score vectors:
   $$\text{Similarity}(A, B) = \frac{A \cdot B}{\|A\| \times \|B\|}$$

3. **Recommendation Score**
   Predict relevance for products that similar users interacted with and the current user has **not** purchased:
   $$\text{Recommendation Score}(p) = \frac{\sum (\text{Similarity}(u, v) \times \text{Score}(v, p))}{\sum \text{Similarity}(u, v)}$$

- **New Users / Guests (Fallback):** Displays the most recently added products (excluding any already purchased items).

---

## Project Structure

```text
ecommerce/
├── admin/                  # Admin panel (dashboard, products, categories, orders, customers)
├── config/
│   └── database.php        # MySQLi database connection ($conn)
├── css/
│   └── style.css           # Storefront & admin styling
├── images/                 # Product photos & placeholder.svg
├── includes/
│   ├── auth.php            # Customer authentication helpers
│   ├── footer.php          # Global footer, newsletter & quick-view modal
│   ├── functions.php       # Shared helpers, wishlist loader & render_product_card()
│   ├── header.php          # Navigation bar, search & user wishlist state
│   └── recommendation.php  # Collaborative filtering algorithm (Steps 1–3 + fallback)
├── js/
│   └── script.js           # Cart, quick view, wishlist sync, reviews & UI interactions
├── about.php               # Store description page
├── account.php             # Customer profile, recent orders & My Wishlist
├── cart.php                # Shopping cart management
├── checkout.php            # Order placement & purchase interaction tracking
├── contact.php             # Contact page
├── database.sql            # Full database schema & starter data
├── index.php               # Home page with "Recommended For You"
├── login.php               # Customer login
├── logout.php              # Customer logout
├── order-confirmation.php  # Order confirmation receipt
├── orders.php              # Customer order history & details
├── product-details.php     # Product page with view tracking & "You May Also Like"
├── products.php            # Filterable product catalog (12 items per load)
├── recommendation-tracker.php # Records view, favorite, unfavorite, review & purchase
└── register.php            # Customer registration
```

---

## Database Tables (`ecommerce_db`)

- `admin` — Admin accounts
- `users` — Registered customers
- `categories` — Product categories (`Electronics`, `Clothing`, `Shoes`, `Accessories`, `Books`)
- `products` — Product catalog (`id`, `category_id`, `name`, `description`, `stock`, `price`, `image`, `created_at`)
- `orders` — Customer orders
- `order_details` — Line items per order
- `user_product_interactions` — User interaction log (`id`, `user_id`, `product_id`, `interaction_type`, `created_at`)

---

## Local Setup (XAMPP)

1. Place the project folder inside `C:\xampp\htdocs\ecommerce`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import `database.sql` to create `ecommerce_db` and starter data.
4. *(Optional)* Update database credentials in `config/database.php` if your MySQL user/password differs from XAMPP defaults (`root` / empty password).
5. Open the storefront in your browser:
   - **Storefront:** `http://localhost/ecommerce/`
   - **Admin Panel:** `http://localhost/ecommerce/admin/login.php`
     - **Username:** `admin`
     - **Password:** `admin000`
