USE AIFreelanceServicesdb;
GO

-- View: Freelancer Dashboard Statistics
CREATE OR ALTER VIEW vw_FreelancerDashboardStats AS
SELECT 
    f.Freelancer_ID,
    (SELECT COUNT(*) FROM Project_Assignment WHERE Freelancer_ID = f.Freelancer_ID AND Assignment_Status = 'Active') AS ActiveProjects,
    (SELECT COUNT(*) FROM Proposal WHERE Freelancer_ID = f.Freelancer_ID AND Proposal_Status = 'Pending') AS PendingProposals,
    (SELECT COUNT(*) FROM Project_Assignment WHERE Freelancer_ID = f.Freelancer_ID AND Assignment_Status = 'Completed') AS CompletedProjects,
    (SELECT ISNULL(SUM(py.Amount), 0) 
     FROM Payment py 
     JOIN Project_Assignment a ON a.Assignment_ID = py.Assignment_ID 
     WHERE a.Freelancer_ID = f.Freelancer_ID AND py.Payment_Status = 'Completed') AS Earnings,
    (SELECT ISNULL(AVG(CAST(r.Rating AS FLOAT)), 0) 
     FROM Review r 
     JOIN Project_Assignment a ON a.Assignment_ID = r.Assignment_ID 
     WHERE a.Freelancer_ID = f.Freelancer_ID AND r.Reviewer_Type = 'Client') AS AverageRating
FROM Freelancer f;
GO

-- View: Freelancer Find Projects
CREATE OR ALTER VIEW vw_FreelancerFindProjects AS
SELECT 
    pr.Project_ID,
    pr.Project_Title,
    pr.Project_Description,
    pr.Budget,
    pr.Start_Date,
    pr.Deadline,
    pr.Created_Date,
    c.Organization_Name
FROM Project pr
JOIN Client c ON c.Client_ID = pr.Client_ID
WHERE pr.Project_Status = 'Open';
GO

-- View: Freelancer Payment History
CREATE OR ALTER VIEW vw_FreelancerPaymentHistory AS
SELECT 
    py.Payment_ID,
    py.Amount,
    py.Payment_Date,
    py.Payment_Method,
    py.Payment_Status,
    py.Transaction_Reference,
    pr.Project_Title,
    a.Freelancer_ID
FROM Payment py
JOIN Project_Assignment a ON a.Assignment_ID = py.Assignment_ID
JOIN Project pr ON pr.Project_ID = a.Project_ID;
GO


 --  2. USER DEFINED FUNCTIONS (UDFs)
CREATE OR ALTER FUNCTION dbo.fn_GetFreelancerTotalEarnings (@FreelancerID INT)
RETURNS DECIMAL(12,2)
AS
BEGIN
    DECLARE @Total DECIMAL(12,2);
    SELECT @Total = ISNULL(SUM(py.Amount), 0)
    FROM Payment py
    JOIN Project_Assignment a ON a.Assignment_ID = py.Assignment_ID
    WHERE a.Freelancer_ID = @FreelancerID AND py.Payment_Status = 'Completed';
    RETURN @Total;
END;
GO

-- Procedure: Submit Proposal
CREATE OR ALTER PROCEDURE sp_Freelancer_SubmitProposal
    @ProjectID INT,
    @FreelancerID INT,
    @ProposedAmount DECIMAL(10,2),
    @EstimatedDuration INT,
    @ProposalDescription VARCHAR(MAX),
    @ProposalFile VARCHAR(100) = NULL,
    @NewProposalID INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRY
        BEGIN TRANSACTION;

        IF NOT EXISTS (SELECT 1 FROM Project WITH (UPDLOCK, HOLDLOCK) WHERE Project_ID = @ProjectID AND Project_Status = 'Open')
        BEGIN
            RAISERROR('This project is no longer open.', 16, 1);
        END

        -- Prevent duplicate proposals
        IF EXISTS (SELECT 1 FROM Proposal WITH (UPDLOCK, HOLDLOCK) WHERE Project_ID = @ProjectID AND Freelancer_ID = @FreelancerID)
        BEGIN
            RAISERROR('You have already submitted a proposal for this project.', 16, 1);
        END

        SELECT @NewProposalID = ISNULL(MAX(Proposal_ID), 0) + 1 FROM Proposal WITH (UPDLOCK, HOLDLOCK);

        INSERT INTO Proposal (Proposal_ID, Project_ID, Freelancer_ID, Proposed_Amount, Estimated_Duration, Proposal_Description, Proposal_File)
        VALUES (@NewProposalID, @ProjectID, @FreelancerID, @ProposedAmount, @EstimatedDuration, @ProposalDescription, @ProposalFile);

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO

-- Procedure: Withdraw Proposal
CREATE OR ALTER PROCEDURE sp_Freelancer_WithdrawProposal
    @ProposalID INT,
    @FreelancerID INT
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE Proposal
    SET Proposal_Status = 'Withdrawn'
    WHERE Proposal_ID = @ProposalID
      AND Freelancer_ID = @FreelancerID
      AND Proposal_Status = 'Pending';

    IF @@ROWCOUNT = 0
    BEGIN
        RAISERROR('The proposal could not be withdrawn. It may already have been processed.', 16, 1);
    END
END;
GO

-- Procedure: Mark Assignment as Completed
CREATE OR ALTER PROCEDURE sp_Freelancer_CompleteAssignment
    @AssignmentID INT,
    @FreelancerID INT
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @ProjectID INT;
        
        SELECT @ProjectID = Project_ID 
        FROM Project_Assignment WITH (UPDLOCK, HOLDLOCK)
        WHERE Assignment_ID = @AssignmentID 
          AND Freelancer_ID = @FreelancerID 
          AND Assignment_Status = 'Active';

        IF @ProjectID IS NULL
        BEGIN
            RAISERROR('Only active projects can be marked as completed.', 16, 1);
        END

        UPDATE Project_Assignment
        SET Assignment_Status = 'Completed'
        WHERE Assignment_ID = @AssignmentID;

        UPDATE Project
        SET Project_Status = 'Completed'
        WHERE Project_ID = @ProjectID
          AND Project_Status = 'In Progress';

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO

CREATE OR ALTER PROCEDURE sp_Freelancer_SubmitComplaint
    @AssignmentID INT,
    @FreelancerID INT,
    @Description VARCHAR(MAX)
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM Project_Assignment WHERE Assignment_ID = @AssignmentID AND Freelancer_ID = @FreelancerID)
    BEGIN
        RAISERROR('Invalid project assignment.', 16, 1);
    END

    DECLARE @NewID INT = (SELECT ISNULL(MAX(Complaint_ID), 0) + 1 FROM Complaint WITH (UPDLOCK, HOLDLOCK));

    INSERT INTO Complaint (Complaint_ID, Assignment_ID, Raised_By, Complaint_Description)
    VALUES (@NewID, @AssignmentID, 'Freelancer', @Description);
END;
GO

-- Procedure: Submit Review
CREATE OR ALTER PROCEDURE sp_Freelancer_SubmitReview
    @AssignmentID INT,
    @FreelancerID INT,
    @Rating INT,
    @Comment VARCHAR(MAX)
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRY
        BEGIN TRANSACTION;

        IF NOT EXISTS (SELECT 1 FROM Project_Assignment WITH (UPDLOCK, HOLDLOCK) WHERE Assignment_ID = @AssignmentID AND Freelancer_ID = @FreelancerID AND Assignment_Status = 'Completed')
        BEGIN
            RAISERROR('This completed project does not belong to your account.', 16, 1);
        END

        IF EXISTS (SELECT 1 FROM Review WITH (UPDLOCK, HOLDLOCK) WHERE Assignment_ID = @AssignmentID AND Reviewer_Type = 'Freelancer')
        BEGIN
            RAISERROR('You have already reviewed this project.', 16, 1);
        END

        DECLARE @NewID INT = (SELECT ISNULL(MAX(Review_ID), 0) + 1 FROM Review WITH (UPDLOCK, HOLDLOCK));

        INSERT INTO Review (Review_ID, Assignment_ID, Reviewer_Type, Rating, Review_Comment)
        VALUES (@NewID, @AssignmentID, 'Freelancer', @Rating, @Comment);

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO

-- Procedure: Add Freelancer Service
CREATE OR ALTER PROCEDURE sp_Freelancer_AddService
    @FreelancerID INT,
    @ServiceID INT,
    @Price DECIMAL(10,2)
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM AI_Service WHERE Service_ID = @ServiceID)
        RAISERROR('The selected service does not exist.', 16, 1);

    IF EXISTS (SELECT 1 FROM Freelancer_Service WITH (UPDLOCK, HOLDLOCK) WHERE Freelancer_ID = @FreelancerID AND Service_ID = @ServiceID)
        RAISERROR('You already offer this service.', 16, 1);

    DECLARE @NewID INT = (SELECT ISNULL(MAX(Freelancer_Service_ID), 0) + 1 FROM Freelancer_Service WITH (UPDLOCK, HOLDLOCK));

    INSERT INTO Freelancer_Service (Freelancer_Service_ID, Freelancer_ID, Service_ID, Service_Price)
    VALUES (@NewID, @FreelancerID, @ServiceID, @Price);
END;
GO

-- Procedure: Add Freelancer Skill
CREATE OR ALTER PROCEDURE sp_Freelancer_AddSkill
    @FreelancerID INT,
    @SkillID INT,
    @Years INT
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM AI_Skill WHERE Skill_ID = @SkillID)
        RAISERROR('The selected skill does not exist.', 16, 1);

    IF EXISTS (SELECT 1 FROM Freelancer_Skill WITH (UPDLOCK, HOLDLOCK) WHERE Freelancer_ID = @FreelancerID AND Skill_ID = @SkillID)
        RAISERROR('You have already added this skill.', 16, 1);

    DECLARE @NewID INT = (SELECT ISNULL(MAX(Freelancer_Skill_ID), 0) + 1 FROM Freelancer_Skill WITH (UPDLOCK, HOLDLOCK));

    INSERT INTO Freelancer_Skill (Freelancer_Skill_ID, Freelancer_ID, Skill_ID, Years_of_Experience)
    VALUES (@NewID, @FreelancerID, @SkillID, @Years);
END;
GO

-- Trigger: Automatically update Project Status to 'Completed' when all assignments are completed.
CREATE OR ALTER TRIGGER trg_AutoCompleteProjectOnAssignment
ON Project_Assignment
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    
    IF UPDATE(Assignment_Status)
    BEGIN
        UPDATE p
        SET p.Project_Status = 'Completed'
        FROM Project p
        INNER JOIN inserted i ON p.Project_ID = i.Project_ID
        INNER JOIN deleted d ON i.Assignment_ID = d.Assignment_ID
        WHERE i.Assignment_Status = 'Completed' 
          AND d.Assignment_Status <> 'Completed'
          AND p.Project_Status = 'In Progress';
    END
END;
GO