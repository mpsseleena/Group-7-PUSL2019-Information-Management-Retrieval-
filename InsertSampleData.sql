USE AIFreelanceServicesdb;

INSERT INTO Freelancer
(Freelancer_ID, Full_Name, Email, Password, Phone, Location, Experience_Years, Portfolio_URL, Registration_Date, Profile_Picture)
VALUES
(1, 'Sarah Fernando', 'sarahfernando@gmail.com', 'Sarah482', '0771234567', 'Colombo', 3, 'https://sarahportfolio.com', '2026-10-10', 'Images/freelancers/f1.jpeg'),
(2, 'John Silva', 'johnsilva@gmail.com', 'John731', '0772345678', 'Kandy', 5, 'https://johnportfolio.com', '2026-10-12', 'Images/freelancers/f2.jpeg'),
(3, 'David Perera', 'davidperera@gmail.com', 'David295', '0773456789', 'Galle', 2, 'https://davidportfolio.com', '2026-10-15', 'Images/freelancers/f3.jpeg'),
(4, 'Emma Wilson', 'emmawilson@gmail.com', 'Emma864', '0774567890', 'Negombo', 4, 'https://emmaportfolio.com', '2026-10-18', 'Images/freelancers/f4.jpeg'),
(5, 'Michael Brown', 'michaelbrown@gmail.com', 'Michael513', '0775678901', 'Colombo', 6, 'https://michaelportfolio.com', '2026-10-20', 'Images/freelancers/f5.jpeg'),
(6, 'Daniel Martin', 'danielmartin@gmail.com', 'Daniel927', '0776789012', 'Matara', 3, 'https://danielmartinportfolio.com', '2026-10-22', 'Images/freelancers/f6.jpeg'),
(7, 'James Smith', 'jamessmith@gmail.com', 'James346', '0777890123', 'Kurunegala', 7, 'https://jamessmithportfolio.com', '2026-10-25', 'Images/freelancers/f7.jpeg'),
(8, 'Robert Taylor', 'roberttaylor@gmail.com', 'Robert681', '0778901234', 'Colombo', 2, 'https://roberttaylorportfolio.com', '2026-10-28', 'Images/freelancers/f8.jpeg'),
(9, 'William Anderson', 'williamanderson@gmail.com', 'William754', '0779012345', 'Gampaha', 5, 'https://williamandersonportfolio.com', '2026-11-01', 'Images/freelancers/f9.jpeg'),
(10, 'Isabella Thomas', 'isabellathomas@gmail.com', 'Isabella219', '0770123456', 'Kandy', 4, 'https://isabellaportfolio.com', '2026-11-05', 'Images/freelancers/f10.jpeg');

INSERT INTO Client
(Client_ID, Organization_Name, Password, Client_Name, Email, Phone, Address, Client_Type, Registration_Date, Profile_Picture)
VALUES
(1, 'Creative Solutions', 'Emily482', 'Emily Carter', 'emilycarter@gmail.com', '0711234567', 'Colombo', 'Company', '2026-10-10', 'Images/clients/c1.jpeg'),
(2, 'Bright Future Media', 'Olivia731', 'Olivia Parker', 'oliviaparker@gmail.com', '0712345678', 'Kandy', 'Company', '2026-10-12', 'Images/clients/c2.jpeg'),
(3, 'TechVision Lanka', 'Daniel295', 'Daniel Roberts', 'danielroberts@gmail.com', '0713456789', 'Galle', 'Individual', '2026-10-15', 'Images/clients/c3.jpeg'),
(4, 'Digital Edge Solutions', 'James864', 'James Wilson', 'jameswilson@gmail.com', '0714567890', 'Negombo', 'Company', '2026-10-18', 'Images/clients/c4.jpeg'),
(5, 'Elegant Designs', 'Sophia513', 'Sophia Bennett', 'sophiabennett@gmail.com', '0715678901', 'Colombo', 'Individual', '2026-10-20', 'Images/clients/c5.jpeg'),
(6, 'NextGen Technologies', 'Michael927', 'Michael Scott', 'michaelscott@gmail.com', '0716789012', 'Matara', 'Company', '2026-10-22', 'Images/clients/c6.jpeg'),
(7, 'Global Connect', 'William346', 'William Harris', 'williamharris@gmail.com', '0717890123', 'Kurunegala', 'Company', '2026-10-25', 'Images/clients/c7.jpeg'),
(8, 'Smart Business Hub', 'Robert681', 'Robert Clark', 'robertclark@gmail.com', '0718901234', 'Colombo', 'Individual', '2026-10-28', 'Images/clients/c8.jpeg'),
(9, 'Pure Creations', 'Isabella754', 'Isabella Moore', 'isabellamoore@gmail.com', '0719012345', 'Gampaha', 'Individual', '2026-11-01', 'Images/clients/c9.jpeg'),
(10, 'Visionary Studios', 'Ava219', 'Ava Thompson', 'avathompson@gmail.com', '0710123456', 'Kandy', 'Company', '2026-11-05', 'Images/clients/c10.jpeg');

INSERT INTO Admin
(Admin_ID, Full_Name, Email, Password, Role)
VALUES
(1, 'Admin One', 'admin1@gmail.com', 'Admin@123', 'Super Admin'),
(2, 'Admin Two', 'admin2@gmail.com', 'Admin@123', 'Moderator'),
(3, 'Admin Three', 'admin3@gmail.com', 'Admin@123', 'Moderator'),
(4, 'Admin Four', 'admin4@gmail.com', 'Admin@123', 'Moderator'),
(5, 'Admin Five', 'admin5@gmail.com', 'Admin@123', 'Moderator'),
(6, 'Admin Six', 'admin6@gmail.com', 'Admin@123', 'Moderator'),
(7, 'Admin Seven', 'admin7@gmail.com', 'Admin@123', 'Moderator'),
(8, 'Admin Eight', 'admin8@gmail.com', 'Admin@123', 'Moderator'),
(9, 'Admin Nine', 'admin9@gmail.com', 'Admin@123', 'Moderator'),
(10, 'Admin Ten', 'admin10@gmail.com', 'Admin@123', 'Moderator');

INSERT INTO Manager
(Manager_ID, Full_Name, Email, Password, Role)
VALUES
(1, 'Manager One', 'manager1@gmail.com', 'Manager@123', 'Manager'),
(2, 'Manager Two', 'manager2@gmail.com', 'Manager@123', 'Manager'),
(3, 'Manager Three', 'manager3@gmail.com', 'Manager@123', 'Manager'),
(4, 'Manager Four', 'manager4@gmail.com', 'Manager@123', 'Manager'),
(5, 'Manager Five', 'manager5@gmail.com', 'Manager@123', 'Manager'),
(6, 'Manager Six', 'manager6@gmail.com', 'Manager@123', 'Manager'),
(7, 'Manager Seven', 'manager7@gmail.com', 'Manager@123', 'Manager'),
(8, 'Manager Eight', 'manager8@gmail.com', 'Manager@123', 'Manager'),
(9, 'Manager Nine', 'manager9@gmail.com', 'Manager@123', 'Manager'),
(10, 'Manager Ten', 'manager10@gmail.com', 'Manager@123', 'Manager');

INSERT INTO AI_Skill
(Skill_ID, Skill_Name, Skill_Description, Skill_Category)
VALUES
(1, 'Python Programming', 'Python development', 'Programming'),
(2, 'Machine Learning', 'ML model development', 'Artificial Intelligence'),
(3, 'Deep Learning', 'Deep neural networks', 'Artificial Intelligence'),
(4, 'Data Analysis', 'Data processing and analysis', 'Data Science'),
(5, 'Natural Language Processing', 'Text processing', 'Artificial Intelligence'),
(6, 'Computer Vision', 'Image recognition', 'Artificial Intelligence'),
(7, 'SQL', 'Database management', 'Database'),
(8, 'Web Development', 'Website development', 'Development'),
(9, 'Data Visualization', 'Visual data representation', 'Data Science'),
(10, 'Generative AI', 'AI content generation', 'Artificial Intelligence');

INSERT INTO Freelancer_Skill
(Freelancer_Skill_ID, Freelancer_ID, Skill_ID, Years_of_Experience)
VALUES
(1, 1, 1, 3),
(2, 1, 7, 2),
(3, 2, 2, 5),
(4, 2, 1, 3),
(5, 2, 5, 2),
(6, 3, 3, 2),
(7, 3, 4, 2),
(8, 4, 6, 4),
(9, 4, 4, 3),
(10, 5, 5, 6),
(11, 5, 2, 4),
(12, 6, 8, 3),
(13, 7, 7, 7),
(14, 7, 9, 4),
(15, 8, 1, 2),
(16, 8, 8, 2),
(17, 9, 9, 3),
(18, 9, 7, 4),
(19, 10, 10, 4),
(20, 10, 1, 2);

INSERT INTO AI_Service
(Service_ID, Service_Name, Service_Description, Service_Category)
VALUES
(1, 'AI Chatbot Development', 'Custom chatbot creation', 'AI Development'),
(2, 'ML Model Development', 'Machine learning models', 'Machine Learning'),
(3, 'Data Analysis Service', 'Business data analysis', 'Data Science'),
(4, 'Image Recognition', 'Image classification systems', 'Computer Vision'),
(5, 'NLP Development', 'Natural language solutions', 'AI Development'),
(6, 'AI Website Development', 'AI integrated websites', 'Web Development'),
(7, 'Predictive Analytics', 'Future trend prediction', 'Data Science'),
(8, 'AI Automation', 'Business process automation', 'AI Automation'),
(9, 'Data Visualization', 'Interactive dashboards', 'Data Science'),
(10, 'Generative AI Solutions', 'Generative AI applications', 'AI Development');

INSERT INTO Freelancer_Service
(Freelancer_Service_ID, Freelancer_ID, Service_ID, Service_Price)
VALUES
(1, 1, 1, 25000.00),
(2, 2, 2, 45000.00),
(3, 3, 3, 30000.00),
(4, 4, 4, 50000.00),
(5, 5, 5, 40000.00),
(6, 6, 6, 35000.00),
(7, 7, 9, 55000.00),
(8, 8, 8, 28000.00),
(9, 9, 9, 20000.00),
(10, 10, 10, 60000.00),
(11, 2, 1, 35000.00),
(12, 2, 5, 38000.00),
(13, 5, 2, 50000.00),
(14, 4, 3, 38000.00),
(15, 8, 6, 30000.00);

INSERT INTO Project
(Project_ID, Client_ID, Project_Title, Project_Description, Project_File, Budget, Start_Date, Deadline, Project_Status, Created_Date)
VALUES
(1, 1, 'AI Customer Support Chatbot', 'Develop an AI chatbot for customer support', 'chatbot.pdf', 30000, '2026-10-25', '2026-11-25', 'Completed', '2026-10-15'),
(2, 2, 'Machine Learning Prediction', 'Create a predictive machine learning model', 'prediction.pdf', 50000, '2026-11-10', '2027-01-10', 'Completed', '2026-11-01'),
(3, 3, 'Business Data Analysis', 'Analyze business sales data', 'analysis.xlsx', 35000, '2026-10-28', '2026-12-05', 'Completed', '2026-10-20'),
(4, 4, 'Image Recognition System', 'Build an image recognition application', 'images.zip', 60000, '2026-11-01', '2026-12-15', 'Completed', '2026-10-25'),
(5, 5, 'NLP Application', 'Develop a natural language processing system', 'nlp.pdf', 45000, '2026-11-05', '2026-12-20', 'Completed', '2026-10-28'),
(6, 6, 'AI Business Website', 'Develop an AI integrated website', 'website.pdf', 40000, '2026-11-08', '2026-12-25', 'Completed', '2026-10-30'),
(7, 7, 'Sales Prediction Dashboard', 'Create a sales prediction dashboard', 'sales.xlsx', 55000, '2026-11-12', '2027-01-15', 'In Progress', '2026-11-05'),
(8, 8, 'Business Automation', 'Automate business processes using AI', 'automation.pdf', 32000, '2026-11-10', '2026-12-30', 'Cancelled', '2026-11-03'),
(9, 9, 'Data Visualization System', 'Develop interactive data dashboards', 'dashboard.pdf', 25000, NULL, '2027-01-30', 'Open', '2026-12-01'),
(10, 10, 'Generative AI Application', 'Build a generative AI application', 'generative.pdf', 65000, '2026-11-15', '2027-01-31', 'In Progress', '2026-11-08'),
(11, 1, 'AI Recommendation Platform', 'Develop a personalised recommendation platform', 'recommendation.pdf', 70000, '2026-11-28', '2027-02-15', 'In Progress', '2026-11-20'),
(12, 2, 'Customer Sentiment Analysis', 'Analyse customer feedback using AI', 'sentiment.pdf', 40000, NULL, '2027-02-20', 'Open', '2026-12-02');

INSERT INTO Project_Requirement
(Requirement_ID, Project_ID, Skill_ID, Requirement_Description, Required_Level)
VALUES
(1, 1, 1, 'Python programming required', 'Intermediate'),
(2, 2, 2, 'Machine learning experience', 'Advanced'),
(3, 3, 4, 'Data analysis knowledge', 'Intermediate'),
(4, 4, 6, 'Computer vision experience', 'Advanced'),
(5, 5, 5, 'NLP development skills', 'Expert'),
(6, 6, 8, 'Web development knowledge', 'Intermediate'),
(7, 7, 9, 'Data visualization skills', 'Advanced'),
(8, 8, 1, 'Python automation skills', 'Intermediate'),
(9, 9, 9, 'Data visualization knowledge', 'Beginner'),
(10, 10, 10, 'Generative AI experience', 'Advanced'),
(11, 11, 2, 'Machine learning experience', 'Advanced'),
(12, 12, 5, 'Natural language processing skills', 'Intermediate');

INSERT INTO Proposal
(Proposal_ID, Project_ID, Freelancer_ID, Proposed_Amount, Estimated_Duration, Proposal_Description, Proposal_File, Submission_Date, Proposal_Status)
VALUES
(1, 1, 1, 28000, 20, 'I can develop a customer support chatbot', 'proposal1.pdf', '2026-10-18', 'Accepted'),
(2, 2, 2, 48000, 45, 'I can develop a machine learning prediction model', 'proposal2.pdf', '2026-11-05', 'Accepted'),
(3, 3, 3, 32000, 25, 'I can perform detailed business data analysis', 'proposal3.pdf', '2026-10-23', 'Accepted'),
(4, 4, 4, 55000, 30, 'I can build an image recognition system', 'proposal4.pdf', '2026-10-28', 'Accepted'),
(5, 5, 5, 42000, 30, 'I can develop an NLP application', 'proposal5.pdf', '2026-10-31', 'Accepted'),
(6, 6, 6, 38000, 28, 'I can create an AI integrated website', 'proposal6.pdf', '2026-11-02', 'Accepted'),
(7, 7, 7, 52000, 50, 'I can develop a predictive sales dashboard', 'proposal7.pdf', '2026-11-08', 'Accepted'),
(8, 8, 8, 30000, 30, 'I can automate business processes', 'proposal8.pdf', '2026-11-06', 'Accepted'),
(9, 9, 9, 22000, 25, 'I can create interactive dashboards', 'proposal9.pdf', '2026-12-03', 'Pending'),
(10, 10, 10, 62000, 60, 'I can build a generative AI application', 'proposal10.pdf', '2026-11-11', 'Accepted'),
(11, 11, 5, 65000, 60, 'I can develop an AI recommendation platform', 'proposal11.pdf', '2026-11-23', 'Accepted'),
(12, 12, 2, 38000, 45, 'I can develop a customer sentiment analysis solution', 'proposal12.pdf', '2026-12-04', 'Pending');

INSERT INTO Project_Assignment
(Assignment_ID, Project_ID, Freelancer_ID, Proposal_ID, Assigned_Date, Assignment_Status)
VALUES
(1, 1, 1, 1, '2026-10-25', 'Completed'),
(2, 2, 2, 2, '2026-11-10', 'Completed'),
(3, 3, 3, 3, '2026-10-28', 'Completed'),
(4, 4, 4, 4, '2026-11-01', 'Completed'),
(5, 5, 5, 5, '2026-11-05', 'Completed'),
(6, 6, 6, 6, '2026-11-08', 'Completed'),
(7, 7, 7, 7, '2026-11-12', 'Active'),
(8, 8, 8, 8, '2026-11-10', 'Cancelled'),
(9, 10, 10, 10, '2026-11-15', 'Active'),
(10, 11, 5, 11, '2026-11-28', 'Active');

INSERT INTO Payment
(Payment_ID, Assignment_ID, Amount, Payment_Date, Payment_Method, Payment_Status, Transaction_Reference)
VALUES
(1, 1, 28000, '2026-11-16', 'Bank Transfer', 'Completed', 'TXN001'),
(2, 2, 48000, '2026-11-12', 'Credit Card', 'Completed', 'TXN002'),
(3, 3, 32000, '2026-11-24', 'Bank Transfer', 'Completed', 'TXN003'),
(4, 4, 55000, '2026-12-03', 'Bank Transfer', 'Completed', 'TXN004'),
(5, 5, 42000, '2026-12-07', 'Credit Card', 'Completed', 'TXN005'),
(6, 6, 38000, '2026-12-07', 'Bank Transfer', 'Completed', 'TXN006'),
(7, 7, 26000, '2026-11-14', 'Bank Transfer', 'Completed', 'TXN007'),
(8, 8, 15000, '2026-11-28', 'Bank Transfer', 'Refunded', 'TXN008'),
(9, 9, 31000, '2026-11-17', 'Credit Card', 'Completed', 'TXN009'),
(10, 10, 32500, '2026-11-30', 'Bank Transfer', 'Completed', 'TXN010');

INSERT INTO Review
(Review_ID, Assignment_ID, Reviewer_Type, Rating, Review_Comment, Review_Date)
VALUES
(1, 1, 'Client', 5, 'Excellent work and timely delivery', '2026-11-17'),
(2, 1, 'Freelancer', 5, 'The client provided clear requirements', '2026-11-18'),
(3, 3, 'Client', 5, 'Very professional service', '2026-11-25'),
(4, 3, 'Freelancer', 5, 'A smooth and professional experience', '2026-11-26'),
(5, 4, 'Client', 4, 'Good quality and accurate results', '2026-12-04'),
(6, 4, 'Freelancer', 5, 'Good communication throughout the project', '2026-12-05'),
(7, 5, 'Client', 5, 'Great technical knowledge and delivery', '2026-12-08'),
(8, 5, 'Freelancer', 4, 'A positive project experience', '2026-12-08'),
(9, 6, 'Freelancer', 5, 'The client provided helpful feedback', '2026-12-08'),
(10, 6, 'Client', 5, 'The completed website met our expectations', '2026-12-09');

INSERT INTO Complaint
(Complaint_ID, Assignment_ID, Raised_By, Complaint_Description, Complaint_Date, Complaint_Status, Admin_ID)
VALUES
(1, 1, 'Freelancer', 'Client requested a minor change to the chatbot greeting messages after approval', '2026-11-05', 'Resolved', 1),
(2, 2, 'Freelancer', 'Client has delayed feedback on the prediction model', '2026-12-03', 'Under Review', 2),
(3, 3, 'Client', 'Requested additional modifications to the data analysis report', '2026-11-12', 'Resolved', 3),
(4, 4, 'Freelancer', 'Client requested changes beyond the original image recognition scope', '2026-11-15', 'Resolved', 4),
(5, 5, 'Client', 'Some NLP application requirements needed clarification', '2026-11-14', 'Resolved', 5),
(6, 6, 'Freelancer', 'Additional information was needed from the website client', '2026-11-18', 'Resolved', 6),
(7, 7, 'Client', 'Sales dashboard progress is slower than expected', '2026-12-05', 'Under Review', 7),
(8, 8, 'Freelancer', 'The business automation project was cancelled before completion', '2026-11-26', 'Resolved', 8),
(9, 9, 'Client', 'The generative AI prototype has produced inaccurate outputs', '2026-12-04', 'Pending', NULL),
(10, 10, 'Freelancer', 'Additional work was requested for the recommendation platform outside the original agreement', '2026-12-06', 'Under Review', 9);

