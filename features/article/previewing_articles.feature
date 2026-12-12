@previewing_articles
Feature: Previewing articles
    In order to see an article as readers will, before they do
    As an Administrator
    I want to preview it in the shop and share that preview with people outside the admin

    Background:
        Given the store operates on a single channel in "United States"
        And I am logged in as an administrator

    @ui
    Scenario: Previewing a draft
        Given the blog has an article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I preview it
        Then I should be previewing "Brewing guide"
        And it should have no publication date yet
        And I should not be able to share it

    @ui
    Scenario: Previewing a scheduled article
        Given it is "2026-06-01 10:00" now
        And the blog has an article "Brewing guide" scheduled for "2026-06-15 09:00"
        When I want to modify the "Brewing guide" article
        And I preview it
        Then I should be previewing "Brewing guide"

    @ui
    Scenario: Previewing an article readers already see
        Given the blog has a published article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I preview it
        Then I should see "Brewing guide" as readers do

    @ui
    Scenario: Not being able to preview an article in no channel
        Given the blog has an article "Brewing guide" in no channel
        When I want to modify the "Brewing guide" article
        Then I should not be able to preview it

    @ui
    Scenario: Not being able to preview an archived article
        Given the blog has an archived article "Brewing guide"
        When I want to modify the "Brewing guide" article
        Then I should not be able to preview it

    @ui @javascript
    Scenario: Sharing a preview
        Given the blog has an article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I share its preview for 30 days
        And I follow the link I was given
        Then I should be previewing "Brewing guide"

    @ui
    Scenario: Keeping a preview away from search engines
        Given the blog has an article "Brewing guide"
        When I follow a preview link of the "Brewing guide" article
        Then I should be previewing "Brewing guide"
        And search engines should be told not to list it

    @ui
    Scenario: Following a link that has expired
        Given it is "2026-06-01 10:00" now
        And the blog has an article "Brewing guide"
        And I have a preview link of the "Brewing guide" article for 7 days
        And it is "2026-06-08 10:01" now
        When I follow that link
        Then I should be told that the link has expired

    @ui
    Scenario: Following a link that was altered
        Given the blog has an article "Brewing guide"
        And I have a preview link of the "Brewing guide" article for 7 days
        When I follow that link altered to last longer
        Then I should not find the preview

    @ui
    Scenario: Following a link of an article archived since
        Given the blog has an article "Brewing guide"
        And I have a preview link of the "Brewing guide" article for 7 days
        And the "Brewing guide" article has been archived
        When I follow that link
        Then I should not find the preview

    @ui
    Scenario: Following a link where the blog is disabled
        Given the blog has an article "Brewing guide"
        And I have a preview link of the "Brewing guide" article for 7 days
        And the blog of the "United States" channel is disabled
        When I follow that link
        Then I should not find the preview
