<?php
require_once __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';

function generate_certificate_pdf($request) {
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('Barangay San Roque');
    $pdf->SetAuthor('Barangay San Roque');
    $pdf->SetTitle($request['certificate_type'] . ' - ' . $request['first_name'] . ' ' . $request['last_name']);
    
    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Add a page
    $pdf->AddPage();
    
    // Add logo (optional)
    $logo_path = __DIR__ . '/../assets/images/logo.jpg';
    if (file_exists($logo_path)) {
        $pdf->Image($logo_path, 10, 10, 30);
    }
    
    // Title
    $pdf->SetFont('helvetica', 'B', 20);
    $pdf->Cell(0, 20, 'Republic of the Philippines', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'Barangay San Roque', 0, 1, 'C');
    $pdf->Cell(0, 10, 'Marikina City', 0, 1, 'C');
    
    $pdf->Ln(10);
    
    // Certificate Title
    $pdf->SetFont('helvetica', 'B', 24);
    $pdf->Cell(0, 20, strtoupper($request['certificate_type']), 0, 1, 'C');
    
    $pdf->Ln(10);
    
    // Body
    $pdf->SetFont('helvetica', '', 12);
    
    $full_name = $request['first_name'] . ' ' . $request['last_name'];
    $date_issued = date('F j, Y');
    $tracking = $request['tracking_code'];
    
    $html = "
    <p>TO WHOM IT MAY CONCERN:</p>
    
    <p>This is to certify that <b>$full_name</b>, is a bonafide resident of Barangay San Roque, Marikina City.</p>
    
    <p>This certification is issued upon the request of the interested party for <i>\"" . $request['purpose'] . "\"</i>.</p>
    
    <p>Issued this $date_issued at Barangay San Roque, Marikina City.</p>
    
    <br><br>
    <table>
        <tr>
            <td width='50%'></td>
            <td width='50%' style='text-align: center;'>
                _________________________<br>
                <b>BARANGAY CAPTAIN</b>
            </td>
        </tr>
    </table>
    
    <br><br>
    <p style='font-size: 10px; color: gray;'>Tracking Code: $tracking</p>
    ";
    
    $pdf->writeHTML($html, true, false, true, false, '');
    
    // Save PDF to file
    $filename = 'certificate_' . $request['id'] . '_' . date('Ymd') . '.pdf';
    $filepath = __DIR__ . '/../uploads/certificates/' . $filename;
    
    // Create directory if not exists
    if (!file_exists(__DIR__ . '/../uploads/certificates/')) {
        mkdir(__DIR__ . '/../uploads/certificates/', 0777, true);
    }
    
    $pdf->Output($filepath, 'F');
    
    return 'uploads/certificates/' . $filename;
}
?>