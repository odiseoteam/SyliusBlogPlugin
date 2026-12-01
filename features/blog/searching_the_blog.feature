@searching_the_blog
Feature: Searching the blog
    In order to find the articles about something
    As a Visitor
    I want to search the titles, excerpts and texts of the articles

    Background:
        Given the store operates on a single channel in "United States"
        And the blog has a published article "Brewing guide"
        And the "Brewing guide" article says "Grind the beans right before brewing."
        And the blog has a published article "Tea time"
        And the blog has an article "Secret beans"

    @ui
    Scenario: Finding an article by its title
        When I search the blog for "brewing"
        Then I should be told about 1 result for "brewing"
        And I should see the article "Brewing guide"

    @ui
    Scenario: Finding an article by its text
        When I search the blog for "beans"
        Then I should see 1 article
        And I should see the article "Brewing guide"

    @ui
    Scenario: Not finding anything
        When I search the blog for "espresso"
        Then I should be told nothing was found for "espresso"

    @ui
    Scenario: Searching with too few letters
        When I search the blog for "te"
        Then I should be told to type at least 3 letters

    @ui
    Scenario: Searching for a wildcard
        When I search the blog for "%%%"
        Then I should be told nothing was found for "%%%"
