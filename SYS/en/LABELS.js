// LABELS.js vue app for Label Live Label Maintenance
// 12/11/24 dse initial

var application = new Vue({
 el:'#crudApp',
 data:{
  Comps:'',
  selectedComp: '',
  enableSelect:1,
  saveSuccess: false,
  updMessg: '',
  allData:'',
  ModelAU:false,
  actionButton:'Insert',
  dynamicTitle:'Add Printer',
  mainServer:'{SRVPHP}',
  drpServer:'{DRPSRV}'
 },
 methods:{
  fetchAllData:function(){
   axios.post(this.mainServer, {
   action:'fetchall',
   company:'-1'
   }).then(function(response){
    application.allData = response.data;
   });
  },
  initVars(flg) {
   if (flg) { application.origId = ''; }
	application.company ='';
 	application.CompId = '';
	application.label_id    ='';
	application.label_desc ='';
	application.labelFileName ='';
	application.labelType ='';
	application.pc_ip ='';
	application.pc_port ='';
	application.pc_printer ='';
	application.pc_window ='';
  },
  showMessage: function(messg){
      // Set message
      application.updMessg = messg;
      application.saveSuccess=true;

                },
   getComps:function(){
   axios.post(this.drpServer, {
    action:'getComps'
   }).then(function(resp){
    application.Comps = resp.data;
   });
  return(true);
  },
  changeSelectedComp (event) {
      this.selectedComp = event.target.options[event.target.options.selectedIndex].value
    this.company = this.selectedComp;
    },

  openModel:function(){
   application.initVars(true);
   application.actionButton   = "Insert";
   application.dynamicTitle   = "Add Printer";
   application.ModelAU        = true;
   application.enableSelect   = 1;
   var x=false;
   x=application.getComps() 
//alert(x);
  // if (0 > 0) application.CompId=0;
   //if (application.CompId == '' && application.Comps.length == 1) application.CompId=application.Comps[0].opt_val;
//alert('compid=' + application.CompId);
//alert('Comps optval ' + application.Comps[0].opt_val);
//alert('Comps length=' + application.Comps.length);

  },
  submitData:function(){
      if(application.company != ''
          && application.label_id != ''
      )
   {
    if(application.actionButton == 'Insert')
    {
     axios.post(this.mainServer, {
     action:'insert',
	company: application.selectedComp,
	label_id: application.label_id,
	label_desc: application.label_desc,
	labelFileName: application.labelFileName,
	labelType: application.labelType,
	pc_ip: application.pc_ip,
	pc_port: application.pc_port,
	pc_printer: application.pc_printer,
	pc_window: application.pc_window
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
     axios.post(this.mainServer, {
     action:'update',
	company: application.selectedComp,
        label_id: application.label_id,
        label_desc: application.label_desc,
	labelFileName: application.labelFileName,
	labelType: application.labelType,
	pc_ip: application.pc_ip,
	pc_port: application.pc_port,
	pc_printer: application.pc_printer,
	pc_window: application.pc_window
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
  fetchData:function(id,lid){
   axios.post(this.mainServer, {
    action:'fetchSingle',
    company:id,
    label_id:lid
   }).then(function(response){
 	application.company = response.data.company;
 	application.CompId = response.data.company;
 	application.selectedComp = response.data.company;
 	application.label_id = response.data.label_id;
 	application.label_desc = response.data.label_desc;
 	application.labelFileName = response.data.labelFileName;
 	application.labelType = response.data.labelType;
 	application.pc_ip = response.data.pc_ip;
 	application.pc_port = response.data.pc_port;
 	application.pc_printer = response.data.pc_printer;
 	application.pc_window = response.data.pc_window;
    application.ModelAU      = true;
    application.actionButton = 'Update';
    application.dynamicTitle = 'Edit Printer';
   });
   application.getComps();
  },
  deleteData:function(comp,zn){
   if(confirm("Are you sure you want to remove this Printer?"))
   {
    axios.post(this.mainServer, {
     action:'delete',
     company: comp,
     label_id: zn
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

