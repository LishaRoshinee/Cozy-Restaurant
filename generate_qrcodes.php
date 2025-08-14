<?php
require 'vendor/autoload.php'; // If you installed via Composer

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\LabelAlignment;
use Endroid\QrCode\Label\Font\NotoSans;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

// --- Configuration ---
$host = "localhost";
$user = "root";
$pass = ""; // Your MySQL password
$db = "myrestaurant";
$baseUrl = "http://localhost/myrestaurant/"; // IMPORTANT: Change to your actual URL
$qrCodeSaveDirectory = __DIR__ . '/qrcodes/'; // Save QR codes in a 'qrcodes' folder in your project root

// --- Create Directory if it doesn't exist ---
if (!is_dir($qrCodeSaveDirectory)) {
    if (!mkdir($qrCodeSaveDirectory, 0775, true)) {
        die("Failed to create QR code directory: " . $qrCodeSaveDirectory);
    }
    echo "Created directory: " . $qrCodeSaveDirectory . "<br>";
} else {
    echo "Directory already exists: " . $qrCodeSaveDirectory . "<br>";
}


// --- Database Connection ---
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Database connected successfully.<br>";

// --- Fetch tables from database ---
$sql = "SELECT table_id, table_number FROM tables";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $table_id = $row['table_id'];
        $table_number = $row['table_number'];
        $qrData = $baseUrl . "menu.php?table_id=" . $table_id;
        $filePath = $qrCodeSaveDirectory . "table_" . $table_id . "_" . preg_replace("/[^a-zA-Z0-9]/", "_", $table_number) . ".png";

        echo "Generating QR for Table ID: $table_id, Number: $table_number, Data: $qrData, Path: $filePath <br>";

        try {
            $qrResult = Builder::create()
                ->writer(new PngWriter())
                ->writerOptions([])
                ->data($qrData)
                ->encoding(new Encoding('UTF-8'))
                ->errorCorrectionLevel(ErrorCorrectionLevel::High)
                ->size(300)
                ->margin(10)
                ->roundBlockSizeMode(RoundBlockSizeMode::Margin)
                // ->logoPath(__DIR__.'/assets/symfony.png') // Optional: Add your logo
                // ->logoResizeToWidth(50)
                // ->logoPunchoutBackground(true)
                ->labelText("Table: " . $table_number) // Optional: Add label below QR
                ->labelFont(new NotoSans(16))
                ->labelAlignment(LabelAlignment::Center)
                ->validateResult(false) // Set to true if you want exceptions on invalid results
                ->build();

            // Save the QR code image
            $qrResult->saveToFile($filePath);

            // Update the database with the QR code URL and image path
            $updateSql = "UPDATE tables SET qr_code_value = ?, qr_code_image_path = ? WHERE table_id = ?";
            $stmt = $conn->prepare($updateSql);
            if ($stmt) {
                $stmt->bind_param("ssi", $qrData, "qrcodes/table_" . $table_id . "_" . preg_replace("/[^a-zA-Z0-9]/", "_", $table_number) . ".png", $table_id); // Store relative path
                $stmt->execute();
                if ($stmt->affected_rows > 0) {
                    echo "Successfully generated and DB updated for table ID: $table_id <br>";
                } else {
                    echo "Generated QR but failed to update DB or no changes needed for table ID: $table_id. Error: " . $stmt->error . "<br>";
                }
                $stmt->close();
            } else {
                echo "Failed to prepare DB update statement for table ID: $table_id. Error: " . $conn->error . "<br>";
            }

        } catch (Exception $e) {
            echo "Error generating QR for table ID $table_id: " . $e->getMessage() . "<br>";
        }
        echo "<hr>";
    }
} else {
    echo "No tables found in the database.";
}

$conn->close();
echo "<h2>QR Code Generation Complete!</h2>";
echo "<p>Check the '{$qrCodeSaveDirectory}' folder.</p>";
?>