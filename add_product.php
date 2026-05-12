<?php
$conn = new mysqli("localhost", "root", "", "sts");

// حفظ المنتج
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $_POST["name"];
    $price = $_POST["price"];
    $description = $_POST["description"];
    $category_id = $_POST["category_id"];
    $attributes = $_POST["attributes"]; // [attribute_id => value]

    // حفظ المنتج
    $stmt = $conn->prepare("INSERT INTO products (name, price, description, category_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdsi", $name, $price, $description, $category_id);
    $stmt->execute();
    $product_id = $stmt->insert_id;
    $stmt->close();

    // حفظ الخصائص المتغيرة
    $stmt_attr = $conn->prepare("INSERT INTO product_attributes (product_id, attribute_id, value) VALUES (?, ?, ?)");
    foreach ($attributes as $attr_id => $value) {
        if (!empty($value)) {
            $stmt_attr->bind_param("iis", $product_id, $attr_id, $value);
            $stmt_attr->execute();
        }
    }
    $stmt_attr->close();

    echo "<p style='color:green;'>✅ تم إضافة المنتج بنجاح!</p>";
}

// جلب الأنواع
$categories = $conn->query("SELECT * FROM categories");
?>

<h2>إضافة منتج</h2>
<form method="POST">
  <label>اسم المنتج:</label>
  <input type="text" name="name" required><br><br>

  <label>السعر:</label>
  <input type="number" step="0.01" name="price" required><br><br>

  <label>الوصف:</label><br>
  <textarea name="description" rows="4" cols="50"></textarea><br><br>

  <label>نوع المنتج:</label>
  <select name="category_id" id="category" onchange="loadAttributes(this.value)" required>
    <option value="">اختر النوع</option>
    <?php while($row = $categories->fetch_assoc()): ?>
      <option value="<?= $row['id'] ?>"><?= $row['name'] ?></option>
    <?php endwhile; ?>
  </select><br><br>

  <div id="attributes-container">
    <!-- سيتم تحميل خصائص النوع هنا -->
  </div>

  <input type="submit" value="حفظ المنتج">
</form>

<script>
function loadAttributes(categoryId) {
  const container = document.getElementById("attributes-container");
  container.innerHTML = "جاري التحميل...";

  fetch("get_attributes.php?category_id=" + categoryId)
    .then(res => res.json())
    .then(data => {
      container.innerHTML = "";
      if (data.length === 0) {
        container.innerHTML = "<p>لا توجد خصائص إضافية لهذا النوع.</p>";
        return;
      }

      data.forEach(attr => {
        const label = document.createElement("label");
        label.textContent = attr.name + ":";
        const input = document.createElement("input");
        input.name = `attributes[${attr.id}]`;
        input.placeholder = attr.name;
        container.appendChild(label);
        container.appendChild(input);
        container.appendChild(document.createElement("br"));
      });
    });
}
</script>
