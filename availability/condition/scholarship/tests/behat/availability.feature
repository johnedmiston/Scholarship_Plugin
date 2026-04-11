@local_scholarship @availability_scholarship
Feature: Restrict activities by scholarship access
  In order to protect scholarship-only activities
  As a teacher
  I need activities to respect scholarship availability

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | student2 | Student   | Two      | student2@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
      | student2 | C1     | student |
    And the following "activities" exist:
      | activity | name                 | intro                | content                          | course | idnumber       | availability                                                   |
      | page     | Scholarship resource | Restricted resource  | Scholarship-only learning content | C1     | scholarshippg  | {"op":"&","showc":[true],"c":[{"type":"scholarship"}]} |
    And the following "local_scholarship > codes" exist:
      | code          | email                | status   | user     | timeexpires |
      | ACTIVEACCESS1 | student2@example.com | redeemed | student2 |             |

  Scenario: A student without an active scholarship cannot access the restricted activity
    When I am on the "Course 1" course page logged in as "student1"
    Then I should see "You have an active scholarship"
    And I should not see "Scholarship-only learning content"

  Scenario: A student with an active scholarship can access the restricted activity
    When I am on the "Scholarship resource" "page activity" page logged in as "student2"
    Then I should see "Scholarship-only learning content"
