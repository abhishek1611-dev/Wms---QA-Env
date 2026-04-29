 <form name="form1" action="putaway.php" method="get">
  <input type="hidden" name="func" id="func" value="chkPart">
  <input type="hidden" name="nh" value="0">
  <input type="hidden" name="toteId" value="144">
  <div class="w3-row-padding w3-margin-bottom">
    <div class="w3-half">
     <div class="container w3-light-blue w3-padding-8">
     <div class="w3-white">
      <div class="w3-padding-8 FormHeaderFont">
</div>
        <span class="w3-light-blue"><br></span>
        <div class="clear"></div>
      <div class="row">
       <div class="col-75">
        <table style="position:relative;left: 6px;" class="table table-bordered table-striped">
         <tr>
          <td colspan="5" class="w3-white">&nbsp;</td>
         </tr>
// put info table here and instructions to go to bin
         <tr>
          <td class="FieldCaptionTD" align="left" width="10%">Scan Part</td>
          <td class="w3-white" colspan="4" align="left" width="10%">
           <input name="partNumber" type="text" class="w3-white" onchange="do_submit();" value="" placeholder="Scan" title="Scan a Part from Tote 144">
          </td>
         </tr>
         <tr>
          <td colspan="5" class="w3-white">&nbsp;</td>
         </tr>

         <tr>
          <td colspan="5">

           <button class="binbutton-small" id="b1" name="B1" value="submit" onclick="do_submit();">Submit</button>

           <button class="binbutton-small" id="b2" name="B2" value="done" onclick="do_done();">Done</button>

          </td>
         </tr>

        </table>
       </div>
      </div>
    <br>

     <div class="col-75" style="word-wrap: normal;font-weight: bold; font-size: large; text-align: cput;">Scan a Part from Tote 144
    </div>

     </div>
     </div>
    </div>
  </div>
 </form>
<script>
 document.form1.partNumber.focus();
function do_done()
{
 document.form1.func.value="donePressed";
 document.form1.submit();
}
</script>
<script>
function do_submit()
{
 document.form1.submit();
}
</script>
