<?php
require 'includes/db_connect.php';

// Handle adding a new supplier
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_supplier'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    
    $stmt = $pdo->prepare("INSERT INTO suppliers (name, phone, email, address) VALUES (:name, :phone, :email, :address)");
    $stmt->execute(['name' => $name, 'phone' => $phone, 'email' => $email, 'address' => $address]);
    header("Location: suppliers.php?success=Supplier Added");
    exit();
}

include 'includes/header.php';
$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY id DESC")->fetchAll();
?>

<div class="d-flex justify-content-between mb-3">
    <h3>Manage Suppliers</h3>
</div>

<?php if(isset($_GET['success'])) echo "<div class='alert alert-success'>".$_GET['success']."</div>"; ?>

<div class="row">
    <!-- Form to Add Supplier -->
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header bg-dark text-white">Add New Supplier</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label>Company Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Phone Number</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Physical Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" name="add_supplier" class="btn btn-dark w-100">Save Supplier</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Table to View Suppliers -->
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Supplier Name</th>
                            <th>Contact Info</th>
                            <th>Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($suppliers as $sup): ?>
                        <tr>
                            <td><?php echo $sup['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($sup['name']); ?></strong></td>
                            <td>
                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($sup['phone']); ?><br>
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($sup['email']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($sup['address']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(!$suppliers) echo "<tr><td colspan='4' class='text-center'>No suppliers found</td></tr>"; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>