@local_scholarship
Feature: Redeem scholarship codes
  In order to use scholarship access
  As a student
  I need to reach the scholarship redemption page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email               |
      | student1 | Student   | One      | student@example.com |
      | student2 | Student   | Two      | other@example.com   |

  Scenario: Student opens the scholarship redemption page
    When I log in as "student1"
    And I visit "/local/scholarship/redeem.php"
    Then I should see "Redeem Your Scholarship Code"
    And I should see "Activate Scholarship"

  Scenario: Student redeems a valid scholarship code
    Given the following "local_scholarship > codes" exist:
      | code       | email               |
      | VALIDCODE1 | student@example.com |
    When I log in as "student1"
    And I visit "/local/scholarship/redeem.php"
    And I set the field "Your scholarship code" to " validcode1 "
    And I press "Activate Scholarship"
    Then I should see "Your scholarship has been activated."
    When I visit "/local/scholarship/redeem.php"
    Then I should see "You have an active scholarship."

  Scenario Outline: Student sees useful redemption errors
    Given the following "local_scholarship > codes" exist:
      | code        | email               | status   | user     | timeissueexpires |
      | WRONGEMAIL  | other@example.com   | issued   |          |                  |
      | EXPIREDCODE | student@example.com | expired  |          |                  |
      | REVOKEDCODE | student@example.com | revoked  |          |                  |
      | USEDCODE    | other@example.com   | redeemed | student2 |                  |
    When I log in as "student1"
    And I visit "/local/scholarship/redeem.php"
    And I set the field "Your scholarship code" to "<code>"
    And I press "Activate Scholarship"
    Then I should see "<message>"

    Examples:
      | code        | message                                                                       |
      | MISSINGCODE | That code is not valid. Please check the code and try again, or contact your administrator. |
      | WRONGEMAIL  | That code is not valid. Please check the code and try again, or contact your administrator. |
      | EXPIREDCODE | That code has expired. Please contact your administrator.                     |
      | REVOKEDCODE | That code is not valid. Please check the code and try again, or contact your administrator. |
      | USEDCODE    | That code has already been used.                                              |
