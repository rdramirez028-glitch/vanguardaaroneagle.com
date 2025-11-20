<?php
include __DIR__ . '/../db.php'; // ✅ Correct path to db.php

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM detachments WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo "<p style='color:green;'>✅ Detachment deleted successfully.</p>";
    } else {
        echo "<p style='color:red;'>❌ Failed to delete detachment.</p>";
    }
    $stmt->close();
}

// Fetch all detachments
$result = $conn->query("SELECT * FROM detachments ORDER BY name ASC");
?>

<h2>Manage Detachments</h2>

<div class="detachment-list">
    <?php while ($row = $result->fetch_assoc()): ?>
        <div class="detachment-folder">
            <a href="?page=view-detachment&id=<?= $row['id'] ?>" class="folder-link">
                📁 <?= htmlspecialchars($row['name']) ?>
            </a>
            <p><strong>Location:</strong> <?= htmlspecialchars($row['location']) ?></p>
            <p>
                <a href="?page=manage-detachments&delete=<?= $row['id'] ?>"
                   onclick="return confirm('Are you sure you want to delete this detachment?');"
                   style="color:red;">❌ Delete</a>
            </p>
        </div>
    <?php endwhile; ?>
</div>

<style>
    .detachment-list {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    }
    .detachment-folder {
        background: #f1f1f1;
        border: 1px solid #ccc;
        border-radius: 8px;
        padding: 15px;
        width: 250px;
        text-align: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        transition: transform 0.2s;
    }
    .detachment-folder:hover {
        transform: scale(1.05);
    }
    .folder-link {
        text-decoration: none;
        font-size: 1.2em;
        color: #007bff;
        display: block;
        margin-bottom: 5px;
    }




    @media (max-width: 1024px) {
    .page-title {
        text-align: center;
        font-size: 1.6em;
    }
}

@media (max-width: 768px) {
    .detachment-list {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    }
    .detachment-card {
        padding: 15px;
    }
    .folder-link {
        font-size: 1.1em;
    }
}

@media (max-width: 480px) {
    .page-title {
        font-size: 1.4em;
    }
    .detachment-list {
        grid-template-columns: 1fr;
    }
    .detachment-card {
        padding: 12px;
    }
}

@media (max-width: 768px) {
    .detachment-details {
        padding: 12px;
        font-size: 14px;
    }

    table th, table td {
        font-size: 13px;
        padding: 8px;
    }

    .btn {
        display: block;
        width: 100%;
        text-align: center;
        padding: 12px;
        font-size: 14px;
        margin-top: 10px;
    }
}

/* 📱 Smaller phones (max-width: 480px) */
@media (max-width: 480px) {
    .detachment-details {
        padding: 10px;
        margin-bottom: 15px;
    }

    table {
        font-size: 12px;
    }

    .btn {
        font-size: 13px;
        padding: 10px;
    }
}
    
   
</style>
