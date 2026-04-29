<?php
require_once("../assets/pdf/fpdf_LabelCode39Js.php");

// code39 example
//$pdf=new PDF_LabelCode39('L7163');
//barcode on page
//$pdf->AddPage();
//$pdf->Code39(80,40,'CODE 39',1,10);
//$pdf->Output();


//Label example


/*------------------------------------------------
To create the object, 2 possibilities:
either pass a custom format via an array
or use a built-in AVERY name
------------------------------------------------*/

// Example of custom format
// $pdf = new PDF_Label(array('paper-size'=>'A4', 'metric'=>'mm', 'marginLeft'=>1, 'marginTop'=>1, 'NX'=>2, 'NY'=>7, 'SpaceX'=>0, 'SpaceY'=>0, 'width'=>99, 'height'=>38, 'font-size'=>14));

// Standard format

$pdf=new PDF_LabelCode39('5160');
//$pdf=new PDF_LabelCode39('5165');
$pdf->AddPage();

// Print labels
for($i=1;$i<=20;$i++)
 {
  $text=sprintf("%d",1000000 + $i);
  $pdf->Add_BarCode($text,1,10);

  // to just add label use; $pdf->Add_Label($text);
  // to just add a barcode, Code39(X,Y,$text,barwidth, barheight)
  // $pdf->Code39(80,40,'CODE 39',1,10);

 } // end for i loop
$pdf->Output();

?>
