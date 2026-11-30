@mod @mod_spotplayer
Feature: Teachers configure SpotPlayer activities
  In order to connect a Moodle course to a SpotPlayer course
  As a teacher
  I need to add a SpotPlayer activity with valid settings

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Taha      | Teacher  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And I log in as "teacher1"

  Scenario: Add a SpotPlayer activity
    When I add a spotplayer activity to course "Course 1" section "1" and I fill the form with:
      | Name                  | Course videos            |
      | SpotPlayer course ID  | 5D2EE35BCDDC092A304AE5EB |
      | Access limit          | 1-10                     |
      | Watermark             | Mobile phone             |
    Then I should see "Course videos"
    And I am on the "Course videos" "spotplayer activity editing" page
    And the field "SpotPlayer course ID" matches value "5d2ee35bcddc092a304ae5eb"
    And the field "Access limit" matches value "1-10"
    And the field "Watermark" matches value "Mobile phone"

  Scenario: Invalid SpotPlayer settings are refused
    When I add a spotplayer activity to course "Course 1" section "1" and I fill the form with:
      | Name                  | Course videos |
      | SpotPlayer course ID  | 12345         |
      | Access limit          | all           |
    Then I should see "A SpotPlayer course ID is 24 characters long"
    And I should see "Enter numbers and ranges separated by commas"

  Scenario: The web player needs a web device when device limits are set
    When I add a spotplayer activity to course "Course 1" section "1" and I fill the form with:
      | Name                  | Course videos            |
      | SpotPlayer course ID  | 5d2ee35bcddc092a304ae5eb |
      | Set device limits     | 1                        |
      | devweb                | 0                        |
    Then I should see "allow at least one web player device"
