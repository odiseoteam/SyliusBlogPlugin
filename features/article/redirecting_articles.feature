@redirecting_articles
Feature: Finding articles at their old addresses
    In order not to lose the readers who saved or linked an article
    As a Visitor
    I want its old addresses to take me to the article

    Background:
        Given the store operates on a single channel in "United States"

    @ui
    Scenario: Following the old address of an article
        Given the blog has a published article "Brewing guide"
        And the "Brewing guide" article has been moved to the slug "coffee-guide"
        When I try to read the article at "brewing-guide"
        Then I should be reading "Brewing guide" at "coffee-guide"

    @ui
    Scenario: Following an address from before several changes
        Given the blog has a published article "Brewing guide"
        And the "Brewing guide" article has been moved to the slug "coffee-guide"
        And the "Brewing guide" article has been moved to the slug "coffee-at-home"
        When I try to read the article at "brewing-guide"
        Then I should be reading "Brewing guide" at "coffee-at-home"

    @ui
    Scenario: Going back to an old address
        Given the blog has a published article "Brewing guide"
        And the "Brewing guide" article has been moved to the slug "coffee-guide"
        And the "Brewing guide" article has been moved to the slug "brewing-guide"
        When I try to read the article at "coffee-guide"
        Then I should be reading "Brewing guide" at "brewing-guide"

    @ui
    Scenario: Finding another article at an old address
        Given the blog has a published article "Brewing guide"
        And the "Brewing guide" article has been moved to the slug "coffee-guide"
        And the blog has a published article "Tea time"
        And the "Tea time" article has been moved to the slug "brewing-guide"
        When I try to read the article at "brewing-guide"
        Then I should be reading "Tea time" at "brewing-guide"

    @ui
    Scenario: Not finding the old address of an article that was archived
        Given the blog has a published article "Brewing guide"
        And the "Brewing guide" article has been moved to the slug "coffee-guide"
        And the "Brewing guide" article has been archived
        When I try to read the article at "brewing-guide"
        Then I should not find it

    @ui
    Scenario: Not finding the address an article had as a draft
        Given the blog has an article "Brewing guide"
        And the "Brewing guide" article has been moved to the slug "coffee-guide"
        And the "Brewing guide" article has been published
        When I try to read the article at "brewing-guide"
        Then I should not find it
