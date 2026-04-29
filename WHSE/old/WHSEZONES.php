<?php

// WHSEZONES.php -- Whse Zone Maintenance
// 12/09/21 dse initial
// 03/14/22 dse add display seq
//TODO
// table needs to be modified to include is pickable
// maybe also put a wayable

/*
 zone_company | smallint(6) | NO   | PRI | NULL    |       |
| zone         | char(3)     | YES  |     | NULL    |       |
| zone_desc    | char(30)    | YES  |     | NULL    |   

*/

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

require($_SESSION["wms"]["wmsConfig"]);
$thisprogram="WHSEZONES.php";
require_once("{$wmsInclude}/chklogin.php");
require_once("{$wmsInclude}/cl_Bluejay.php");
$title="Warehouse Zone Maintenance";
$panelTitle="Warehouse Zones";
$Bluejay=$top;
$SRVPHP="{$wmsServer}/WHSEZONES_srv.php";
$DRPSRV="{$wmsServer}/dropdowns.php";
$js=<<<HTML
  <link href="/jq/bootstrap.min.css" rel="stylesheet">
  <script src="/jq/vue_2.6.14_min.js"></script>
  <script src="/jq/axios.min.js"></script>
  <style>
   .modal-mask {
     position: fixed;
     z-index: 9998;
     top: 0;
     left: 0;
     width: 100%;
     height: 100%;
     background-color: rgba(0, 0, 0, .5);
     display: table;
     transition: opacity .3s ease;
   }

   .modal-wrapper {
     display: table-cell;
     vertical-align: middle;
   }
  .messg {
    color: red;
    font-weight: bold;
    font-size: large;
    text-align: center;
  }
  .btnlink {
   border: none;
   background-color: transparent;
  }
  .required {
    color: red;
 }
  </style>
<script>
 function disp_pwd()
 {
     var j=document.getElementById('pwd');
     var j1=document.getElementById('pwd1');
     j1.title=j.value;
 }
</script>

HTML;
$pg=new Bluejay;
$pg->title=$title;
$pg->js=$js;
$pg->Display();


$htm=<<<HTML
  <div class="container" id="crudApp">
   <br />
   <h3 class="FormHeaderFont" align="center">{$title}</h3>
      <div class="col-md-6" v-if="saveSuccess">
    <div class="messg">{{ updMessg }} </div>
</div>
   <br />
   <div class="panel panel-default">
    <div class="panel-heading">
     <div class="row">
      <div class="col-md-6">
       <h3 class="panel-title">{$panelTitle}</h3>
      </div>
      <div class="col-md-6" align="right">
       <button class="btnlink" @click="openModel" value="Add"><img border="0" src="images/add1.png" title="Add New Record"></button>
      </div>
     </div>
    </div>
    <div class="panel-body">
     <div class="table-responsive">
      <table class="table table-bordered table-striped">
       <tr>
        <th class="FieldCaptionTD">Warehouse#</th>
        <th class="FieldCaptionTD">Warehouse Zone</th>
        <th class="FieldCaptionTD">Description</th>
        <th class="FieldCaptionTD">Display Seq</th>
        <th class="FieldCaptionTD">Pickable</th>
        <th class="FieldCaptionTD">Action</th>
       </tr>
       <tr v-for="row in allData">
        <td align="right">{{ row.zone_company }}</td>
        <td>{{ row.zone }}</td>
        <td>{{ row.zone_desc }}</td>
        <td>{{ row.display_seq }}</td>
        <td>
<input title="Picking is allowed for this Zone" type="checkbox" true-value="1" false-value="0"  v-model="row.is_pickable" disabled> 
</td>
        <td><button class="btnlink" name="edit" @click="fetchData(row.zone_company,row.zone)"><img src="images/edit2.png" border="0" title="Edit this Record"></button>
        <button class="btnlink" name="delete" @click="deleteData(row.zone_company,row.zone)"><img src="images/trash2.png" border="0" title="Delete this Record"></button></td>
       </tr>
      </table>
     </div>
    </div>
   </div>
   <div v-if="ModelAU">
    <transition name="model">
     <div class="modal-mask">
      <div class="modal-wrapper">
       <div class="modal-dialog">
        <div class="modal-content">
         <div class="modal-header">
          <button type="button" class="close" @click="ModelAU=false"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title FormSubHeaderFont">{{ dynamicTitle }}</h4>
         </div>
         <div class="modal-body">
<! -- Company Select -->
           <div class="form-group">
           <input type="hidden" v-model="CompId" />
           <label title="Company/Store/Warehouse Number">Warehouse </label><span class="required">&nbsp;*</span>
           <select class="form-control" @change="changeSelectedComp(\$event)" :disabled="enableSelect == 0">
            <option value="CompId">Please Select Warehouse</option>
            <option v-for="Comp in Comps" :key="Comp.opt_val" :value="Comp.opt_val" :selected="Comp.opt_val === CompId"> {{ Comp.opt_desc }}</option>
          </select>
<! -- in Company Select -->

          <div class="form-group">
           <label title="">Zone</label><span class="required">&nbsp;*</span>
           <input type="text" title="The Warehouse Zone" class="form-control" v-model="zone"/>
          </div>
          <div class="form-group">
           <label title="Description of Zone">Description</label>
           <input type="text" title="Description of Zone" class="form-control" v-model="zone_desc" />
          <div>
          <div class="form-group">
           <label title="Display Sequence">Display Sequence</label>
           <input type="text" title="Display Sequence" class="form-control" v-model="display_seq" />
          <div>
          <div class="form-group">
           <table>
            <tr>
            <td><input type="checkbox" title="Is this Zone Pickable" v-model="is_pickable" true-value="1" false-value="0" /></td>
            <td>&nbsp;<label title="Is this Zone Pickable">Pickable</label></td>
            </tr>
           </table>
          <div>

          <div align="center">
           <input type="button" class="btn btn-success btn-xs" v-model="actionButton" @click="submitData" />
          </div>
         </div>
        </div>
       </div>
      </div>
     </div>
    </transition>
   </div>
  </div>
 </body>
</html>

<script>

var application = new Vue({
 el:'#crudApp',
 data:{
  Comps:'',
  selectedComp: null,
  enableSelect:1,
  saveSuccess: false,
  updMessg: '',
  allData:'',
  ModelAU:false,
  actionButton:'Insert',
  dynamicTitle:'Add Warehouse Zone',
 },
 methods:{
  fetchAllData:function(){
   axios.post('{$SRVPHP}', {
   action:'fetchall',
   zone_company:'-1'
   }).then(function(response){
    application.allData = response.data;
   });
  },
  initVars(flg) {
   if (flg) { application.origId = ''; }
	application.zone_company ='';
 	application.CompId = '';
	application.zone    ='';
	application.zone_desc ='';
	application.display_seq ='';
	application.is_pickable =false;
  },
  showMessage: function(messg){
      // Set message
      application.updMessg = messg;
      application.saveSuccess=true;

                },
   getComps:function(){
   axios.post('{$DRPSRV}', {
    action:'getComps'
   }).then(function(resp){
    application.Comps = resp.data;
   });

  },
  changeSelectedComp (event) {
      this.selectedComp = event.target.options[event.target.options.selectedIndex].value
    this.zone_company = this.selectedComp;
    },

  openModel:function(){
   application.initVars(true);
   application.actionButton   = "Insert";
   application.dynamicTitle   = "Add Warehouse Zone";
   application.ModelAU        = true;
   application.enableSelect   = 1;
   application.getComps();

  },
  submitData:function(){
      if(application.zone_company != ''
          && application.zone != ''
      )
   {
    if(application.actionButton == 'Insert')
    {
     axios.post('{$SRVPHP}', {
     action:'insert',
	zone_company: application.selectedComp,
	zone: application.zone,
	zone_desc: application.zone_desc,
	display_seq: application.display_seq,
	is_pickable: application.is_pickable
     }).then(function(response){
      application.showMessage(response.data.message);
      setTimeout(() => {  application.showMessage(""); }, 5000);
      application.ModelAU        = false;
      application.enableSelect   = 0;
      application.fetchAllData();
      application.initVars(false);
     });
    }
    if(application.actionButton == 'Update')
    {
     axios.post('{$SRVPHP}', {
     action:'update',
	zone_company: application.selectedComp,
        zone: application.zone,
	display_seq: application.display_seq,
	is_pickable: application.is_pickable
     }).then(function(response){
      application.showMessage(response.data.message);
      setTimeout(() => {  application.showMessage(""); }, 5000);
      application.ModelAU = false;
      application.fetchAllData();
      application.initVars(false);
     });
    }
   }
   else
   {
    alert("Please Enter All fields with an Asterisk");
   }
  },
  fetchData:function(id,zn){
   axios.post('{$SRVPHP}', {
    action:'fetchSingle',
    zone_company:id,
    zone:zn
   }).then(function(response){
 	application.zone_company = response.data.zone_company;
 	application.CompId = response.data.zone_company;
 	application.selectedComp = response.data.zone_company;
 	application.zone = response.data.zone;
 	application.zone_desc = response.data.zone_desc;
	application.display_seq = response.data.display_seq;
	application.is_pickable = response.data.is_pickable;
    application.ModelAU      = true;
    application.actionButton = 'Update';
    application.dynamicTitle = 'Edit Warehouse Zone';
   });
   application.getComps();
  },
  deleteData:function(comp,zn){
   if(confirm("Are you sure you want to remove this Warehouse Zone?"))
   {
    axios.post('{$SRVPHP}', {
     action:'delete',
     zone_company: comp,
     zone: zn
    }).then(function(response){
      application.showMessage(response.data.message);
      setTimeout(() => {  application.showMessage(""); }, 5000);
     application.fetchAllData();
    });

   }
  }
 },
 created:function(){
  this.fetchAllData();
 }
});

</script>

HTML;
echo $htm;
?>
