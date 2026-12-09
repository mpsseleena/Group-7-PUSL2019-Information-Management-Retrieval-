USE AIFreelanceServicesdb;
GO



CREATE OR ALTER VIEW vw_ClientDashboardStats AS
SELECT 
    Client_ID,
    COUNT(Project_ID) AS TotalProjects,
    SUM(CASE WHEN Project_Status = 'Open' THEN 1 ELSE 0 END) AS OpenProjects,
    SUM(CASE WHEN Project_Status = 'In Progress' THEN 1 ELSE 0 END) AS OngoingProjects,
    SUM(CASE WHEN Project_Status = 'Completed' THEN 1 ELSE 0 END) AS CompletedProjects
FROM Project
GROUP BY Client_ID;
GO


CREATE OR ALTER VIEW vw_ClientFindFreelancers AS
SELECT 
    F.Freelancer_ID,
    F.Full_Name,
    F.Location,
    F.Experience_Years,
    F.Portfolio_URL,
    F.Profile_Picture,
    ISNULL(R.Average_Rating, 0) AS Average_Rating,
    ISNULL(R.Total_Reviews, 0) AS Total_Reviews
FROM Freelancer F
LEFT JOIN (
    SELECT 
        PA.Freelancer_ID,
        AVG(CAST(RV.Rating AS DECIMAL(10,2))) AS Average_Rating,
        COUNT(RV.Review_ID) AS Total_Reviews
    FROM Project_Assignment PA
    INNER JOIN Review RV ON PA.Assignment_ID = RV.Assignment_ID
    WHERE RV.Reviewer_Type = 'Client'
    GROUP BY PA.Freelancer_ID
) R ON F.Freelancer_ID = R.Freelancer_ID;
GO


CREATE OR ALTER VIEW vw_ClientPaymentHistory AS
SELECT 
    Payment.Payment_ID,
    Payment.Amount,
    Payment.Payment_Date,
    Payment.Payment_Method,
    Payment.Payment_Status,
    Payment.Transaction_Reference,
    Project.Project_Title,
    Freelancer.Full_Name,
    Project.Client_ID
FROM Payment
INNER JOIN Project_Assignment ON Payment.Assignment_ID = Project_Assignment.Assignment_ID
INNER JOIN Project ON Project_Assignment.Project_ID = Project.Project_ID
INNER JOIN Freelancer ON Project_Assignment.Freelancer_ID = Freelancer.Freelancer_ID;
GO


CREATE OR ALTER VIEW vw_ClientProposals AS
SELECT 
    Proposal.Proposal_ID,
    Proposal.Proposed_Amount,
    Proposal.Estimated_Duration,
    Proposal.Proposal_Description,
    Proposal.Submission_Date,
    Proposal.Proposal_Status,
    Project.Project_ID,
    Project.Project_Title,
    Project.Project_File,
    Project.Project_Status,
    Freelancer.Full_Name,
    Project.Client_ID
FROM Proposal
INNER JOIN Project ON Proposal.Project_ID = Project.Project_ID
INNER JOIN Freelancer ON Proposal.Freelancer_ID = Freelancer.Freelancer_ID;
GO


CREATE OR ALTER PROCEDURE sp_Client_CreateProject
    @ClientID INT,
    @Title VARCHAR(150),
    @Description VARCHAR(MAX),
    @ProjectFile VARCHAR(100) = NULL,
    @Budget DECIMAL(10,2),
    @StartDate DATE = NULL,
    @Deadline DATE = NULL,
    @NewProjectID INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    SELECT @NewProjectID = ISNULL(MAX(Project_ID), 0) + 1 FROM Project WITH (UPDLOCK, HOLDLOCK);

    INSERT INTO Project (Project_ID, Client_ID, Project_Title, Project_Description, Project_File, Budget, Start_Date, Deadline, Project_Status)
    VALUES (@NewProjectID, @ClientID, @Title, @Description, @ProjectFile, @Budget, @StartDate, @Deadline, 'Open');
END;
GO


CREATE OR ALTER PROCEDURE sp_Client_ConfirmPayment
    @PaymentID INT,
    @ClientID INT,
    @PaymentMethod VARCHAR(50),
    @TransactionReference VARCHAR(100) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE Payment
    SET Payment_Status = 'Completed',
        Payment_Method = @PaymentMethod,
        Transaction_Reference = @TransactionReference,
        Payment_Date = CAST(GETDATE() AS DATE)
    WHERE Payment_ID = @PaymentID
      AND Payment_Status = 'Pending'
      AND EXISTS (
          SELECT 1
          FROM Project_Assignment PA
          INNER JOIN Project P ON PA.Project_ID = P.Project_ID
          WHERE PA.Assignment_ID = Payment.Assignment_ID
            AND P.Client_ID = @ClientID
      );

    IF @@ROWCOUNT = 0
    BEGIN
        RAISERROR('Payment could not be updated. It may already be completed or unavailable.', 16, 1);
    END
END;
GO


CREATE OR ALTER PROCEDURE sp_Client_AcceptProposal
    @ProposalID INT,
    @ClientID INT
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRY
        BEGIN TRANSACTION;
        DECLARE @ProjectID INT, @FreelancerID INT, @ProposedAmount DECIMAL(10,2), @ProjectStatus VARCHAR(30), @ProposalStatus VARCHAR(20);
        
        SELECT 
            @ProjectID = p.Project_ID,
            @FreelancerID = p.Freelancer_ID,
            @ProposedAmount = p.Proposed_Amount,
            @ProjectStatus = pr.Project_Status,
            @ProposalStatus = p.Proposal_Status
        FROM Proposal p WITH (UPDLOCK, HOLDLOCK)
        INNER JOIN Project pr WITH (UPDLOCK, HOLDLOCK) ON p.Project_ID = pr.Project_ID
        WHERE p.Proposal_ID = @ProposalID AND pr.Client_ID = @ClientID;

        IF @ProjectID IS NULL
            RAISERROR('Proposal not found or you do not have permission to manage it.', 16, 1);

        IF @ProposalStatus != 'Pending'
            RAISERROR('This proposal has already been processed.', 16, 1);

        IF @ProjectStatus != 'Open'
            RAISERROR('This project is no longer available for accepting proposals.', 16, 1);

        IF EXISTS (SELECT 1 FROM Project_Assignment WHERE Project_ID = @ProjectID)
            RAISERROR('An assignment already exists for this project.', 16, 1);

        IF @ProposedAmount <= 0
            RAISERROR('The proposed amount is invalid. Cannot create payment.', 16, 1);

        DECLARE @AssignmentID INT = (SELECT ISNULL(MAX(Assignment_ID), 0) + 1 FROM Project_Assignment WITH (UPDLOCK, HOLDLOCK));
        DECLARE @PaymentID INT = (SELECT ISNULL(MAX(Payment_ID), 0) + 1 FROM Payment WITH (TABLOCKX, HOLDLOCK));

        UPDATE Proposal SET Proposal_Status = 'Accepted' WHERE Proposal_ID = @ProposalID;
        UPDATE Proposal SET Proposal_Status = 'Rejected' WHERE Project_ID = @ProjectID AND Proposal_ID <> @ProposalID AND Proposal_Status = 'Pending';

        INSERT INTO Project_Assignment (Assignment_ID, Project_ID, Freelancer_ID, Proposal_ID, Assigned_Date, Assignment_Status)
        VALUES (@AssignmentID, @ProjectID, @FreelancerID, @ProposalID, GETDATE(), 'Active');

        INSERT INTO Payment (Payment_ID, Assignment_ID, Amount, Payment_Status)
        VALUES (@PaymentID, @AssignmentID, @ProposedAmount, 'Pending');

        UPDATE Project SET Project_Status = 'In Progress' WHERE Project_ID = @ProjectID;

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO


CREATE OR ALTER PROCEDURE sp_Client_RejectProposal
    @ProposalID INT,
    @ClientID INT
AS
BEGIN
    SET NOCOUNT ON;
    
    UPDATE Proposal
    SET Proposal_Status = 'Rejected'
    WHERE Proposal_ID = @ProposalID
      AND Proposal_Status = 'Pending'
      AND EXISTS (
          SELECT 1 FROM Project p 
          WHERE p.Project_ID = Proposal.Project_ID AND p.Client_ID = @ClientID
      );

    IF @@ROWCOUNT = 0
    BEGIN
        RAISERROR('The proposal could not be rejected. It may have already been processed.', 16, 1);
    END
END;
GO



CREATE OR ALTER TRIGGER trg_AutoUpdateProjectStatusOnAssignment
ON Project_Assignment
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;
    
    UPDATE p
    SET p.Project_Status = 'In Progress'
    FROM Project p
    INNER JOIN inserted i ON p.Project_ID = i.Project_ID
    WHERE p.Project_Status = 'Open';
END;
GO

CREATE OR ALTER VIEW vw_ClientProposals AS
SELECT 
    Proposal.Proposal_ID,
    Proposal.Proposed_Amount,
    Proposal.Estimated_Duration,
    Proposal.Proposal_Description,
    Proposal.Submission_Date,
    Proposal.Proposal_Status,
    Project.Project_ID,
    Project.Project_Title,
    Project.Project_File,
    Project.Project_Status, 
    Freelancer.Full_Name,
    Project.Client_ID
FROM Proposal
INNER JOIN Project ON Proposal.Project_ID = Project.Project_ID
INNER JOIN Freelancer ON Proposal.Freelancer_ID = Freelancer.Freelancer_ID;
GO
