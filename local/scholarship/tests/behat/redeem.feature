@local_scholarship
Feature: Redeem scholarship codes
  In order to use scholarship access
  As a student
  I need to reach the scholarship redemption page

  Scenario: Student opens the scholarship redemption page
    Given the following "users" exist:
      | username | firstname | lastname | email               |
      | student1 | Student   | One      | student@example.com |
    When I log in as "student1"
    And I visit "/local/scholarship/redeem.php"
    Then I should see "Redeem Your Scholarship Code"
    And I should see "Activate Scholarship"

  Scenario: Admin opens the scholarship code management page
    Given I log in as "admin"
    When I visit "/local/scholarship/admin_dashboard.php"
    Then I should see "Scholarship Code Management"
    And I should see "Issue New Scholarship Code"
