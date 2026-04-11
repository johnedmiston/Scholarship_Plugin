@local_scholarship
Feature: Manage scholarship codes
  In order to grant and revoke scholarship access
  As a manager
  I need to manage scholarship codes from the admin dashboard

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Manager   | One      | manager1@example.com |
      | student1 | Student   | One      | student@example.com  |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: Manager opens the scholarship code management page
    When I log in as "manager1"
    And I visit "/local/scholarship/admin_dashboard.php"
    Then I should see "Scholarship Code Management"
    And I should see "Issue New Scholarship Code"

  Scenario: Manager issues a code and sees it in the dashboard
    When I log in as "manager1"
    And I visit "/local/scholarship/admin_dashboard.php"
    And I set the following fields to these values:
      | email | issued@example.com |
      | notes | Emergency grant    |
    And I press "Issue and email code"
    Then I should see "Scholarship issued"
    And I should see "issued@example.com"
    And I should see "Emergency grant"
    And I should see "Issued"

  Scenario: Manager filters codes by status and search
    Given the following "local_scholarship > codes" exist:
      | code        | email              | status  |
      | FILTERONE   | alpha@example.com  | issued  |
      | FILTERTWO   | beta@example.com   | expired |
      | FILTERTHREE | gamma@example.com  | revoked |
    When I log in as "manager1"
    And I visit "/local/scholarship/admin_dashboard.php"
    And I set the field "Search email or code" to "beta"
    And I press "Filter"
    Then I should see "beta@example.com"
    And I should not see "alpha@example.com"
    When I set the field "Search email or code" to ""
    And I set the field "status" to "Revoked"
    And I press "Filter"
    Then I should see "gamma@example.com"
    And I should not see "beta@example.com"

  Scenario: Manager revokes an issued code
    Given the following "local_scholarship > codes" exist:
      | code       | email               | status |
      | REVOKEME1  | student@example.com | issued |
    When I log in as "manager1"
    And I visit "/local/scholarship/admin_dashboard.php"
    And I click on "Revoke" "link" in the "REVOKEME1" "table_row"
    Then I should see "Scholarship code revoked."
    And I should see "Revoked" in the "REVOKEME1" "table_row"

  Scenario: A non-manager does not see scholarship management controls
    When I log in as "student1"
    And I visit "/local/scholarship/redeem.php"
    Then I should not see "Scholarship Code Management"
    And I should not see "Issue New Scholarship Code"
