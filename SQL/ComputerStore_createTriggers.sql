
USE ComputerStore;
GO

-- Trigger: Check stock before inserting order detail
CREATE TRIGGER trg_CheckStock
ON OrderDetail
INSTEAD OF INSERT
AS
BEGIN
    DECLARE @ProductID INT;
    DECLARE @Quantity INT;
    DECLARE @AvailableStock INT;
    DECLARE @OrderID INT;
    
    -- Get data from inserted table using Select
    SELECT @ProductID = ProductID, @Quantity = Quantity, @OrderID = OrderID FROM inserted;
    
    -- Get available stock
    SELECT @AvailableStock = Stock FROM Product WHERE ProductID = @ProductID;
    
    IF @AvailableStock < @Quantity
    BEGIN
        RAISERROR ('Insufficient stock for this product', 16, 1);
        ROLLBACK TRANSACTION;
    END
    ELSE
    BEGIN
        -- Insert into OrderDetail
        INSERT INTO OrderDetail (OrderID, ProductID, Quantity, UnitPrice)
        SELECT OrderID, ProductID, Quantity, UnitPrice FROM inserted;
        
        -- Update stock
        UPDATE Product
        SET Stock = Stock - @Quantity
        WHERE ProductID = @ProductID;
        
        -- Update order total using Subquery
        UPDATE Orders
        SET TotalAmount = (
            SELECT SUM(Quantity * UnitPrice)
            FROM OrderDetail
            WHERE OrderID = @OrderID
        )
        WHERE OrderID = @OrderID;
    END
END;
GO

-- Trigger: Restore stock when order detail is deleted
CREATE TRIGGER trg_RestoreStock
ON OrderDetail
AFTER DELETE
AS
BEGIN
    -- Deleting an order removes all its lines at once, so handle every deleted row
    UPDATE Product
    SET Stock = Stock + (
        SELECT SUM(d.Quantity) FROM deleted d WHERE d.ProductID = Product.ProductID
    )
    WHERE ProductID IN (SELECT ProductID FROM deleted);

    UPDATE Orders
    SET TotalAmount = ISNULL((
        SELECT SUM(od.Quantity * od.UnitPrice)
        FROM OrderDetail od
        WHERE od.OrderID = Orders.OrderID
    ), 0)
    WHERE OrderID IN (SELECT OrderID FROM deleted);
END;
GO

-- Trigger: Audit log for product changes (Replaced INNER JOIN with Subqueries)
CREATE TRIGGER trg_ProductAudit
ON Product
AFTER UPDATE
AS
BEGIN
    INSERT INTO AuditLog (TableName, Operation, RecordID, Details)
    SELECT 
        'Product',
        'UPDATE',
        i.ProductID,
        'Price: ' + 
        CAST((SELECT Price FROM deleted WHERE ProductID = i.ProductID) AS NVARCHAR) + 
        ' -> ' + 
        CAST(i.Price AS NVARCHAR) +
        ', Stock: ' + 
        CAST((SELECT Stock FROM deleted WHERE ProductID = i.ProductID) AS NVARCHAR) + 
        ' -> ' + 
        CAST(i.Stock AS NVARCHAR)
    FROM inserted i;
END;
GO

PRINT 'All triggers created successfully';
GO