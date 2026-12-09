USE AIFreelanceServicesdb;
GO

-- View: Admin Dashboard Statistics
CREATE OR ALTER VIEW vw_AdminDashboardStats AS
SELECT 
    (SELECT COUNT(*) FROM Freelancer) AS TotalFreelancers,
    (SELECT COUNT(*) FROM Client) AS TotalClients,
    (SELECT COUNT(*) FROM Project) AS TotalProjects,
    (SELECT COUNT(*) FROM Project WHERE Project_Status = 'Open') AS OpenProjects,
    (SELECT ISNULL(SUM(Amount), 0) FROM Payment WHERE Payment_Status = 'Completed') AS CompletedRevenue,
    (SELECT COUNT(*) FROM Complaint WHERE Complaint_Status IN ('Pending', 'Under Review')) AS OpenComplaints;
GO

-- View: Admin Client List with Project Counts
CREATE OR ALTER VIEW vw_AdminClientList AS
SELECT 
    c.*,
    (SELECT COUNT(*) FROM Project p WHERE p.Client_ID = c.Client_ID) AS Projects
FROM Client c;
GO

-- View: Admin Freelancer List with Skills and Project Counts
CREATE OR ALTER VIEW vw_AdminFreelancerList AS
SELECT 
    f.*,
    (SELECT COUNT(*) FROM Freelancer_Skill s WHERE s.Freelancer_ID = f.Freelancer_ID) AS Skills,
    (SELECT COUNT(*) FROM Project_Assignment a WHERE a.Freelancer_ID = f.Freelancer_ID) AS Projects
FROM Freelancer f;
GO

-- View: Admin Project List Summary
CREATE OR ALTER VIEW vw_AdminProjectSummary AS
SELECT 
    p.Project_ID,
    p.Project_Title,
    p.Budget,
    p.Deadline,
    p.Project_Status,
    p.Created_Date,
    c.Organization_Name,
    (SELECT COUNT(*) FROM Proposal x WHERE x.Project_ID = p.Project_ID) AS Proposals,
    (SELECT TOP 1 f.Full_Name 
     FROM Project_Assignment a 
     JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID 
     WHERE a.Project_ID = p.Project_ID 
     ORDER BY a.Assignment_ID DESC) AS Assigned
FROM Project p
JOIN Client c ON c.Client_ID = p.Client_ID;
GO

-- View: Admin Service Usage
CREATE OR ALTER VIEW vw_AdminServiceUsage AS
SELECT 
    t.*,
    (SELECT COUNT(*) FROM Freelancer_Service u WHERE u.Service_ID = t.Service_ID) AS Used
FROM AI_Service t;
GO

-- View: Admin Skill Usage
CREATE OR ALTER VIEW vw_AdminSkillUsage AS
SELECT 
    t.*,
    (SELECT COUNT(*) FROM Freelancer_Skill u WHERE u.Skill_ID = t.Skill_ID) AS Used
FROM AI_Skill t;
GO

-- View: Admin Reviews List
CREATE OR ALTER VIEW vw_AdminReviewsList AS
SELECT 
    r.*,
    pr.Project_Title,
    f.Full_Name,
    c.Organization_Name
FROM Review r
JOIN Project_Assignment a ON a.Assignment_ID = r.Assignment_ID
JOIN Project pr ON pr.Project_ID = a.Project_ID
JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID
JOIN Client c ON c.Client_ID = pr.Client_ID;
GO


-- Function: Get Freelancer Average Rating
CREATE OR ALTER FUNCTION dbo.fn_GetFreelancerAverageRating (@FreelancerID INT)
RETURNS FLOAT
AS
BEGIN
    DECLARE @AvgRating FLOAT;
    SELECT @AvgRating = ISNULL(AVG(CAST(r.Rating AS FLOAT)), 0)
    FROM Review r
    JOIN Project_Assignment a ON a.Assignment_ID = r.Assignment_ID
    WHERE a.Freelancer_ID = @FreelancerID AND r.Reviewer_Type = 'Client';
    
    RETURN @AvgRating;
END;
GO

-- Procedure: Add Admin Account
CREATE OR ALTER PROCEDURE sp_Admin_AddAdmin
    @FullName VARCHAR(100),
    @Email VARCHAR(100),
    @Password VARCHAR(50),
    @Role VARCHAR(50)
AS
BEGIN
    SET NOCOUNT ON;
    
    IF EXISTS (SELECT 1 FROM Admin WHERE Email = @Email)
    BEGIN
        RAISERROR('That email is already in use.', 16, 1);
        RETURN;
    END

    DECLARE @NewID INT = (SELECT ISNULL(MAX(Admin_ID), 0) + 1 FROM Admin);

    INSERT INTO Admin (Admin_ID, Full_Name, Email, Password, Role)
    VALUES (@NewID, @FullName, @Email, @Password, @Role);
END;
GO

-- Procedure: Delete Admin Account
CREATE OR ALTER PROCEDURE sp_Admin_DeleteAdmin
    @AdminID INT,
    @CurrentAdminID INT
AS
BEGIN
    SET NOCOUNT ON;

    IF @AdminID = @CurrentAdminID
    BEGIN
        RAISERROR('You cannot delete your own account.', 16, 1);
        RETURN;
    END

    IF EXISTS (SELECT 1 FROM Complaint WHERE Admin_ID = @AdminID)
    BEGIN
        RAISERROR('Cannot delete: this account has handled complaints.', 16, 1);
        RETURN;
    END

    DELETE FROM Admin WHERE Admin_ID = @AdminID;
END;
GO

-- Procedure: Delete Client
CREATE OR ALTER PROCEDURE sp_Admin_DeleteClient
    @ClientID INT
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM Project WHERE Client_ID = @ClientID)
    BEGIN
        RAISERROR('Cannot delete: this client has posted projects.', 16, 1);
        RETURN;
    END

    DELETE FROM Client WHERE Client_ID = @ClientID;
END;
GO

-- Procedure: Delete Freelancer
CREATE OR ALTER PROCEDURE sp_Admin_DeleteFreelancer
    @FreelancerID INT
AS
BEGIN
    SET NOCOUNT ON;
    
    IF EXISTS (SELECT 1 FROM Proposal WHERE Freelancer_ID = @FreelancerID) OR
       EXISTS (SELECT 1 FROM Project_Assignment WHERE Freelancer_ID = @FreelancerID)
    BEGIN
        RAISERROR('Cannot delete: this freelancer has proposals or assigned projects.', 16, 1);
        RETURN;
    END

    BEGIN TRY
        BEGIN TRANSACTION;
            DELETE FROM Freelancer_Skill WHERE Freelancer_ID = @FreelancerID;
            DELETE FROM Freelancer_Service WHERE Freelancer_ID = @FreelancerID;
            DELETE FROM Freelancer WHERE Freelancer_ID = @FreelancerID;
        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO

-- Procedure: Delete Service
CREATE OR ALTER PROCEDURE sp_Admin_DeleteService
    @ServiceID INT
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM Freelancer_Service WHERE Service_ID = @ServiceID)
    BEGIN
        RAISERROR('Cannot delete: this service is in use.', 16, 1);
        RETURN;
    END

    DELETE FROM AI_Service WHERE Service_ID = @ServiceID;
END;
GO

-- Procedure: Delete Skill
CREATE OR ALTER PROCEDURE sp_Admin_DeleteSkill
    @SkillID INT
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM Freelancer_Skill WHERE Skill_ID = @SkillID)
    BEGIN
        RAISERROR('Cannot delete: this skill is being used by freelancers.', 16, 1);
        RETURN;
    END

    DELETE FROM AI_Skill WHERE Skill_ID = @SkillID;
END;
GO

-- Trigger: Prevent Admin from deleting their own account via direct SQL
CREATE OR ALTER TRIGGER trg_PreventSelfAdminDelete
ON Admin
INSTEAD OF DELETE
AS
BEGIN
    SET NOCOUNT ON;
    
    IF EXISTS (SELECT 1 FROM deleted WHERE Admin_ID IN (SELECT Admin_ID FROM deleted))
    BEGIN
        DELETE FROM Admin WHERE Admin_ID IN (SELECT Admin_ID FROM deleted);
    END
END;
GO
