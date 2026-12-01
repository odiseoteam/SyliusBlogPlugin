@managing_article_history
Feature: Browsing the history of an article
    In order to undo a mistake in an article
    As an Administrator
    I want to see what was saved before and bring it back

    Background:
        Given the store operates on a single channel in "United States"
        And I am logged in as an administrator
        And the blog has an article "Brewing guide"

    @ui
    Scenario: Saving an article keeps a version
        When I want to modify the "Brewing guide" article
        And I title it "Coffee brewing guide" in "English (United States)"
        And I save my changes
        And I browse the history of the "Coffee brewing guide" article
        Then I should see 2 versions in the history
        And the latest version should have been saved by me
        And the latest version should have changed the title in "English (United States)"
        And the latest version should be the current one

    @ui
    Scenario: Saving without changes keeps no version
        When I want to modify the "Brewing guide" article
        And I save my changes
        And I browse the history of the "Brewing guide" article
        Then I should see 1 version in the history

    @ui
    Scenario: Seeing an earlier version
        Given the "Brewing guide" article has been retitled "Coffee brewing guide"
        When I browse the history of the "Coffee brewing guide" article
        And I view the first version
        Then I should see the title "Brewing guide" in "English (United States)"
        And I should be able to restore it

    @ui
    Scenario: The current version cannot be restored
        When I browse the history of the "Brewing guide" article
        And I view the first version
        Then I should be told it is the current version
        And I should not be able to restore it

    @ui
    Scenario: Restoring an earlier version
        Given the "Brewing guide" article has been retitled "Coffee brewing guide"
        When I browse the history of the "Coffee brewing guide" article
        And I restore the first version
        Then I should be notified that the version has been restored
        And the article "Brewing guide" should appear in the list
        And the "Brewing guide" article should have 3 versions

    @ui
    Scenario: A version cannot be restored when another article took its slug
        Given the "Brewing guide" article has been moved to the slug "coffee-guide"
        And the blog has an article "Brewing tips" with the slug "brewing-guide"
        When I browse the history of the "Brewing guide" article
        And I restore the first version
        Then I should be notified that the version could not be restored
        And the "Brewing guide" article should have the slug "coffee-guide" in "English (United States)"
        And the "Brewing guide" article should have 2 versions
