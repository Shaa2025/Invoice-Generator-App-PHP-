<?php
require_once('tcpdf/tcpdf.php');
include 'db.php';

if (!isset($_GET['id'])) {
    die("Invoice ID not provided");
}

$invoice_id = $_GET['id'];

// Fetch invoice data
$sql = "SELECT i.*, c.name as customer_name, c.email, c.phone, c.address
        FROM invoices i
        JOIN customers c ON i.customer_id = c.id
        WHERE i.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$invoice) {
    die("Invoice not found");
}

// Fetch invoice items
$sql = "SELECT ii.*, p.name as product_name
        FROM invoice_items ii
        JOIN products p ON ii.product_id = p.id
        WHERE ii.invoice_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Invoice Generator');
$pdf->SetTitle('Invoice #' . $invoice['invoice_number']);
$pdf->SetSubject('Invoice');

// Set default header data
$pdf->SetHeaderData('', 0, 'Invoice Generator', 'Invoice #' . $invoice['invoice_number']);

// Set header and footer fonts
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// Set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
    require_once(dirname(__FILE__) . '/lang/eng.php');
    $pdf->setLanguageArray($l);
}

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 12);

// Set colors
$pdf->SetTextColor(0, 51, 102); // Dark blue for headers

// Invoice header
$html = '<h1 style="color: #003366;">Invoice</h1>';
$html .= '<table border="0" cellspacing="3" cellpadding="4">';
$html .= '<tr><td><strong>Invoice Number:</strong></td><td>' . $invoice['invoice_number'] . '</td></tr>';
$html .= '<tr><td><strong>Invoice Date:</strong></td><td>' . date('Y-m-d', strtotime($invoice['invoice_date'])) . '</td></tr>';
if ($invoice['due_date']) {
    $html .= '<tr><td><strong>Due Date:</strong></td><td>' . date('Y-m-d', strtotime($invoice['due_date'])) . '</td></tr>';
}
$html .= '</table><br>';

// Customer information
$html .= '<h3>Bill To:</h3>';
$html .= '<table border="0" cellspacing="3" cellpadding="4">';
$html .= '<tr><td><strong>Name:</strong></td><td>' . $invoice['customer_name'] . '</td></tr>';
if ($invoice['email']) {
    $html .= '<tr><td><strong>Email:</strong></td><td>' . $invoice['email'] . '</td></tr>';
}
if ($invoice['phone']) {
    $html .= '<tr><td><strong>Phone:</strong></td><td>' . $invoice['phone'] . '</td></tr>';
}
if ($invoice['address']) {
    $html .= '<tr><td><strong>Address:</strong></td><td>' . nl2br($invoice['address']) . '</td></tr>';
}
$html .= '</table><br>';

// Invoice items
$html .= '<h3>Items:</h3>';
$html .= '<table border="1" cellspacing="0" cellpadding="4" style="border-color: #003366;">';
$html .= '<tr style="background-color: #e6f3ff;"><th style="color: #003366;"><strong>Product</strong></th><th style="color: #003366;"><strong>Quantity</strong></th><th style="color: #003366;"><strong>Price</strong></th><th style="color: #003366;"><strong>Total</strong></th></tr>';

foreach ($items as $item) {
    $html .= '<tr>';
    $html .= '<td>' . $item['product_name'] . '</td>';
    $html .= '<td>' . $item['quantity'] . '</td>';
    $html .= '<td>$' . number_format($item['price'], 2) . '</td>';
    $html .= '<td>$' . number_format($item['total'], 2) . '</td>';
    $html .= '</tr>';
}

$html .= '<tr style="background-color: #cce7ff;"><td colspan="3" align="right" style="color: #003366;"><strong>Total:</strong></td><td style="color: #003366;"><strong>$' . number_format($invoice['total'], 2) . '</strong></td></tr>';
$html .= '</table>';

// Output the HTML content
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF document
$pdf->Output('invoice_' . $invoice['invoice_number'] . '.pdf', 'D');