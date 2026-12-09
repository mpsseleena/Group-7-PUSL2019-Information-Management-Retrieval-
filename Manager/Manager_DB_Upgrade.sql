
USE AIFreelanceServicesdb;
GO

-- View: Manager Dashboard Statistics
CREATE OR ALTER VIEW vw_ManagerDashboardStats AS
SELECT 
    (SELECT COUNT(*) FROM Project_Assignment WHERE Assignment_Status = 'Active') AS ActiveAssignments,
    (SELECT COUNT(*) FROM Project WHERE Project_Status = 'Open') AS OpenProjects,
    (SELECT COUNT(*) FROM Proposal WHERE Proposal_Status = 'Pending') AS PendingProposals,
    (SELECT ISNULL(SUM(Amount), 0) FROM Payment WHERE Payment_Status = 'Pending') AS PendingPayments,
    (SELECT ISNULL(SUM(Amount), 0) FROM Payment WHERE Payment_Status = 'Completed') AS CompletedPayments,
    (SELECT COUNT(*) FROM Complaint WHERE Complaint_Status IN ('Pending', 'Under Review')) AS OpenComplaints;
GO

-- View: Manager Project Summary
CREATE OR ALTER VIEW vw_ManagerProjectSummary AS
SELECT 
    p.Project_ID,
    p.Project_Title,
    p.Project_Description,
    p.Budget,
    p.Start_Date,
    p.Deadline,
    p.Project_Status,
    c.Organization_Name,
    (SELECT COUNT(*) FROM Proposal x WHERE x.Project_ID = p.Project_ID) AS Proposals,
    (SELECT TOP 1 f.Full_Name 
     FROM Project_Assignment a 
     JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID 
     WHERE a.Project_ID = p.Project_ID) AS Assigned
FROM Project p
JOIN Client c ON c.Client_ID = p.Client_ID;
GO

-- View: Manager Payment History
CREATE OR ALTER VIEW vw_ManagerPaymentHistory AS
SELECT 
    y.Payment_ID,
    y.Amount,
    y.Payment_Date,
    y.Payment_Method,
    y.Payment_Status,
    y.Transaction_Reference,
    p.Project_Title,
    f.Full_Name AS Freelancer_Name,
    c.Organization_Name AS Client_Name
FROM Payment y
JOIN Project_Assignment a ON a.Assignment_ID = y.Assignment_ID
JOIN Project p ON p.Project_ID = a.Project_ID
JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID
JOIN Client c ON c.Client_ID = p.Client_ID;
GO

-- View: Manager Complaint Summary
CREATE OR ALTER VIEW vw_ManagerComplaintSummary AS
SELECT 
    c.Complaint_ID,
    c.Raised_By,
    c.Complaint_Description,
    c.Complaint_Date,
    c.Complaint_Status,
    p.Project_Title,
    f.Full_Name AS Freelancer_Name,
    cl.Organization_Name AS Client_Name,
    ad.Full_Name AS Handler_Name
FROM Complaint c
JOIN Project_Assignment a ON a.Assignment_ID = c.Assignment_ID
JOIN Project p ON p.Project_ID = a.Project_ID
JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID
JOIN Client cl ON cl.Client_ID = p.Client_ID
LEFT JOIN Admin ad ON ad.Admin_ID = c.Admin_ID;
GO

-- Function: Calculate Total Completed Earnings for a Freelancer
CREATE OR ALTER FUNCTION dbo.fn_Manager_GetFreelancerEarnings (@FreelancerID INT)
RETURNS DECIMAL(12,2)
AS
BEGIN
    DECLARE @Total DECIMAL(12,2);
    SELECT @Total = ISNULL(SUM(y.Amount), 0)
    FROM Payment y
    JOIN Project_Assignment a ON a.Assignment_ID = y.Assignment_ID
    WHERE a.Freelancer_ID = @FreelancerID AND y.Payment_Status = 'Completed';
    RETURN @Total;
END;
GO

-- Function: Calculate Total Completed Spending for a Client
CREATE OR ALTER FUNCTION dbo.fn_Manager_GetClientSpending (@ClientID INT)
RETURNS DECIMAL(12,2)
AS
BEGIN
    DECLARE @Total DECIMAL(12,2);
    SELECT @Total = ISNULL(SUM(y.Amount), 0)
    FROM Payment y
    JOIN Project_Assignment a ON a.Assignment_ID = y.Assignment_ID
    JOIN Project p ON p.Project_ID = a.Project_ID
    WHERE p.Client_ID = @ClientID AND y.Payment_Status = 'Completed';
    RETURN @Total;
END;
GO


-- Procedure: Update Assignment Status
CREATE OR ALTER PROCEDURE sp_Manager_UpdateAssignmentStatus
    @AssignmentID INT,
    @Status VARCHAR(30)
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @ProjectID INT;

        SELECT @ProjectID = Project_ID 
        FROM Project_Assignment WITH (UPDLOCK, HOLDLOCK)
        WHERE Assignment_ID = @AssignmentID;

        IF @ProjectID IS NULL
        BEGIN
            RAISERROR('Assignment not found.', 16, 1);
        END

        UPDATE Project_Assignment
        SET Assignment_Status = @Status
        WHERE Assignment_ID = @AssignmentID;

        DECLARE @ProjectStatus VARCHAR(30);
        IF @Status = 'Active' SET @ProjectStatus = 'In Progress';
        ELSE IF @Status = 'Completed' SET @ProjectStatus = 'Completed';
        ELSE IF @Status = 'Cancelled' SET @ProjectStatus = 'Cancelled';

        UPDATE Project
        SET Project_Status = @ProjectStatus
        WHERE Project_ID = @ProjectID;

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO

-- Trigger: Automatically update Project Status when Assignment changes
CREATE OR ALTER TRIGGER trg_Manager_AutoUpdateProjectStatus
ON Project_Assignment
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    
    IF UPDATE(Assignment_Status)
    BEGIN
        UPDATE p
        SET p.Project_Status = CASE 
            WHEN i.Assignment_Status = 'Active' THEN 'In Progress'
            WHEN i.Assignment_Status = 'Completed' THEN 'Completed'
            WHEN i.Assignment_Status = 'Cancelled' THEN 'Cancelled'
            ELSE p.Project_Status
        END
        FROM Project p
        INNER JOIN inserted i ON p.Project_ID = i.Project_ID;
    END
END;
GO