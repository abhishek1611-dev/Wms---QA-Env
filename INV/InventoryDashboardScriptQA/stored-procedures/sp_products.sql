DELIMITER $$

CREATE PROCEDURE GetProductByName(IN p_product_name VARCHAR(255))
BEGIN
    SELECT *
    FROM products
    WHERE product_name = p_product_name;
END $$

DELIMITER ;