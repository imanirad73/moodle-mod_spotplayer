@mod @mod_spotplayer
Feature: Students get their SpotPlayer licence in the activity
  In order to watch a course protected by SpotPlayer
  As a student
  I need to request my licence and see its key

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                | phone2      |
      | student1 | Sara      | Ahmadi   | student1@example.com | 09120000001 |
      | student2 | Reza      | Karimi   | student2@example.com |             |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
      | student2 | C1     | student |
    And the following "activities" exist:
      | activity   | name        | course | idnumber | spcourseid               | watermarkfield |
      | spotplayer | Videos      | C1     | sp1      | 5d2ee35bcddc092a304ae5eb | email          |
      | spotplayer | Mobile only | C1     | sp2      | 5d2ee35bcddc092a304ae5ec | phone2         |

  Scenario: A student without a licence sees what the watermark will show
    When I am on the "Videos" "spotplayer activity" page logged in as "student1"
    Then I should see "Your Email address (student1@example.com) will be shown as a watermark"
    And "Get my licence" "button" should exist
    And I should see "carry visible and hidden watermarks"

  Scenario: A student whose watermark field is empty cannot request a licence
    When I am on the "Mobile only" "spotplayer activity" page logged in as "student2"
    Then I should see "the field \"Mobile phone\" in your profile is empty"
    And "Get my licence" "button" should not exist

  Scenario: A student with a licence sees the licence key and no request button
    Given the following "mod_spotplayer > licenses" exist:
      | user     | spcourseid               | licensekey         | watermark            |
      | student1 | 5d2ee35bcddc092a304ae5eb | 0001behatlicensekey | student1@example.com |
    When I am on the "Videos" "spotplayer activity" page logged in as "student1"
    Then I should see "0001behatlicensekey"
    And "Copy licence key" "button" should exist
    And "Open the web player" "button" should exist
    And "Get my licence" "button" should not exist

  @javascript
  Scenario: A student copies the licence key
    Given the following "mod_spotplayer > licenses" exist:
      | user     | spcourseid               | licensekey          | watermark            |
      | student1 | 5d2ee35bcddc092a304ae5eb | 0001behatlicensekey | student1@example.com |
    When I am on the "Videos" "spotplayer activity" page logged in as "student1"
    And I press "Copy licence key"
    Then I should see "Licence key copied to the clipboard."

  Scenario: A failed licence request can be tried again
    Given the following "mod_spotplayer > licenses" exist:
      | user     | spcourseid               | licenseid | licensekey | status | lasterror       |
      | student1 | 5d2ee35bcddc092a304ae5eb |           |            | 2      | Not enough credit |
    When I am on the "Videos" "spotplayer activity" page logged in as "student1"
    Then I should see "Your licence could not be created."
    And I should see "Not enough credit"
    And "Try again" "button" should exist
