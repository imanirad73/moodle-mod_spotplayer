@mod @mod_spotplayer
Feature: Teachers and administrators see SpotPlayer licences
  In order to follow which students have a licence
  As a teacher or an administrator
  I need to see the licence lists with links to the SpotPlayer panel

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Taha      | Teacher  | teacher1@example.com |
      | student1 | Sara      | Ahmadi   | student1@example.com |
      | student2 | Reza      | Karimi   | student2@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity   | name   | course | idnumber | spcourseid               |
      | spotplayer | Videos | C1     | sp1      | 5d2ee35bcddc092a304ae5eb |

  Scenario: A teacher sees a message while no student can get a licence
    When I am on the "Videos" "spotplayer activity" page logged in as "teacher1"
    Then I should see "No one can get a licence in this activity yet."
    And "Get my licence" "button" should not exist

  Scenario: A teacher sees the students and their licences, but not the licence keys
    Given the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
      | student2 | C1     | student |
    And the following "mod_spotplayer > licenses" exist:
      | user     | spcourseid               | licenseid                | licensekey     | watermark            |
      | student1 | 5d2ee35bcddc092a304ae5eb | 5dcab540796f5d4d48a6570f | 0001secretkey  | student1@example.com |
    When I am on the "Videos" "spotplayer activity" page logged in as "teacher1"
    Then I should see "Sara Ahmadi"
    And I should see "Issued"
    And I should see "Reza Karimi"
    And I should see "No licence yet"
    And "Open in SpotPlayer panel" "link" should exist
    And I should not see "0001secretkey"
    And "Create licence" "button" should exist
    And "Create licences for all students without one" "link" should exist

  Scenario: A teacher is asked to confirm before creating licences in bulk
    Given the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
      | student2 | C1     | student |
    When I am on the "Videos" "spotplayer activity" page logged in as "teacher1"
    And I click on "Create licences for all students without one" "link"
    Then I should see "Create SpotPlayer licences for 2 students who do not have one yet?"
    And I press "Create licences for all students without one"
    And I should see "The licences will be created in the background"
    And I should see "Licences for the students without one are being created in the background."

  Scenario: An administrator sees all licences and can filter those of users no longer enrolled
    Given the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And the following "mod_spotplayer > licenses" exist:
      | user     | spcourseid               | licenseid                | watermark            |
      | student1 | 5d2ee35bcddc092a304ae5eb | 5dcab540796f5d4d48a6570f | student1@example.com |
      | student2 | 5d2ee35bcddc092a304ae5eb | 5dcab540796f5d4d48a65710 | student2@example.com |
    When I log in as "admin"
    And I visit "/mod/spotplayer/licenses.php"
    Then I should see "Sara Ahmadi"
    And I should see "Reza Karimi"
    And I should see "Unenrolling a user or deleting a course does not change the user's SpotPlayer licence"
    And I click on "Show only licences of users no longer enrolled" "link"
    And I should see "There are no licences of users who are no longer enrolled."

  Scenario: An administrator sees a message when there are no licences
    When I log in as "admin"
    And I visit "/mod/spotplayer/licenses.php"
    Then I should see "No licences have been created yet."
