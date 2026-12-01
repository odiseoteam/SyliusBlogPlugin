@publishing_articles
Feature: Publishing articles
    In order to decide when readers see an article
    As an Administrator
    I want to publish, schedule, unpublish, archive and duplicate articles

    Background:
        Given the store operates on a single channel in "United States"
        And I am logged in as an administrator

    @ui
    Scenario: Publishing a draft
        Given the blog has an article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I publish it
        Then I should be notified that it has been published
        And the "Brewing guide" article should be published
        And the "Brewing guide" article should have a publication date

    @ui
    Scenario: Scheduling an article
        Given it is "2026-06-01 10:00" now
        And the blog has an article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I set its publication date to "2026-06-15 09:00"
        And I save my changes
        And I publish it
        Then the "Brewing guide" article should be published on "2026-06-15 09:00"
        And the article "Brewing guide" should be scheduled in the list

    @ui
    Scenario: Trying to publish an article without channels
        Given the blog has an article "Brewing guide" in no channel
        When I want to modify the "Brewing guide" article
        And I try to publish it
        Then I should be notified that it needs a channel to be published
        And the "Brewing guide" article should be a draft

    @ui
    Scenario: Trying to take a published article out of every channel
        Given the blog has a published article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I make it unavailable in the "United States" channel
        And I try to save my changes
        Then I should be notified that it needs a channel to be published

    @ui
    Scenario: Unpublishing an article
        Given the blog has a published article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I unpublish it
        Then I should be notified that it has been unpublished
        And the "Brewing guide" article should be a draft
        And the "Brewing guide" article should have a publication date

    @ui
    Scenario: Archiving an article
        Given the blog has a published article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I archive it
        Then I should be notified that it has been archived
        And the "Brewing guide" article should be archived

    @ui
    Scenario: Restoring an archived article
        Given the blog has an archived article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I restore it
        Then I should be notified that it has been restored
        And the "Brewing guide" article should be a draft

    @ui
    Scenario: Publishing an article from the list
        Given the blog has an article "Brewing guide"
        When I browse articles
        And I publish the "Brewing guide" article from the list
        Then I should be notified that it has been published
        And the "Brewing guide" article should be published

    @ui @javascript
    Scenario: Publishing several articles at once
        Given the blog has an article "Brewing guide"
        And the blog has an article "Tea time"
        When I browse articles
        And I check the "Brewing guide" article
        And I check the "Tea time" article
        And I publish them
        Then I should be notified that 2 articles have been published
        And the "Brewing guide" article should be published
        And the "Tea time" article should be published

    @ui @javascript
    Scenario: Publishing several articles at once skips the ones without channels
        Given the blog has an article "Brewing guide"
        And the blog has an article "Tea time" in no channel
        When I browse articles
        And I check the "Brewing guide" article
        And I check the "Tea time" article
        And I publish them
        Then I should be notified that 1 article has been published
        And I should be warned that "Tea time" has been skipped because it needs a channel
        And the "Brewing guide" article should be published
        And the "Tea time" article should be a draft

    @ui @javascript
    Scenario: Archiving several articles at once
        Given the blog has a published article "Brewing guide"
        And the blog has an article "Tea time"
        When I browse articles
        And I check the "Brewing guide" article
        And I check the "Tea time" article
        And I archive them
        Then I should be notified that 2 articles have been archived
        And the "Brewing guide" article should be archived
        And the "Tea time" article should be archived

    @ui
    Scenario: Duplicating an article
        Given the blog has a published article "Brewing guide"
        And the blog has a category "Coffee"
        And the "Brewing guide" article is in the "Coffee" category
        And the "Brewing guide" article has the "mugs.jpg" image
        When I want to modify the "Brewing guide" article
        And I duplicate it
        Then I should be notified that it has been duplicated
        And I should be editing the article "BREWING_GUIDE-copy"
        And the article "BREWING_GUIDE-copy" should be a draft without a publication date
        And the article "BREWING_GUIDE-copy" should have the slug "brewing-guide-copy" in "English (United States)"
        And the article "BREWING_GUIDE-copy" should be in the "Coffee" category
        And the article "BREWING_GUIDE-copy" should have its own copy of the image

    @ui
    Scenario: Duplicating an article twice
        Given the blog has an article "Brewing guide"
        When I want to modify the "Brewing guide" article
        And I duplicate it
        And I want to modify the article "BREWING_GUIDE"
        And I duplicate it
        Then I should be editing the article "BREWING_GUIDE-copy-2"
        And the article "BREWING_GUIDE-copy-2" should have the slug "brewing-guide-copy-2" in "English (United States)"
