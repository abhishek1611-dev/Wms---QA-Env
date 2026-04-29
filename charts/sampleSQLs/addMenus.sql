delete from WEB_MENU where menu_num in (1001,1002);

insert ignore into WEB_MENU ( menu_num, menu_line, menu_desc, menu_image, menu_url,
            menu_priv, menu_target)
values
(1001, 1, "Incoming", "fa-sign-in-alt", "/wms/Inbound/inbound_desk.php",0,""),
(1001, 2, "Putaway", "fa-sitemap", "/wms/Inbound/putawayList1.php",0,"" ),
(1001, 3, "Outgoing", "fa-sign-out-alt","/wms/Outbound/outbound_desk.php",0,""),
(1001, 4, "Adjustments", "fa-bar-item", "#", 0,"" ),
(1001, 5, "Replenishment", "fa-bar-item", "#", 0,"" ),
(1001, 6, "Inventory", "fa-bar-item", "#", 0,"" ),
(1001, 7, "Returns", "fa-bar-item", "#", 0,"" ),
(1001, 8, "History", "fa-history", "/wms/IC/stockvw.php", 0,"" ),
(1001,90, "Settings", "fa-bar-item", "#", 0,"" ),

(1002, 1, "Incoming", "fa-sign-in-alt", "/wms/Inbound/inbound_desk.php", 0, ""),
(1002, 2, "Outgoing", "fa-sign-out-alt", "/wms/Outbound/outbound_desk.php", 0, ""),
(1002, 3, "Warehouse Operations","fa-sitemap","/wms/Outbound/outbound_desk.php",0, ""),
(1002, 4, "User Statistics","fa-users","/wms/Outbound/outbound_desk.php", 0, "")

;
