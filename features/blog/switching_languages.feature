@switching_languages
Feature: Switching the language of the blog
    In order to keep reading in my language
    As a Visitor
    I want to see the page I am in when I switch the language of the store

    Background:
        Given the store operates on a single channel in "United States"
        And that channel allows to shop using "English (United States)" and "Spanish (Spain)" locales

    @ui
    Scenario: Switching the language of an article
        Given the blog has a published article "Brewing guide"
        And the "Brewing guide" article is called "Guía de café" in "es_ES"
        When I read the "Brewing guide" article
        And I switch to "es_ES"
        Then I should be reading "Guía de café" at "guia-de-cafe" in "es_ES"

    @ui
    Scenario: Switching to a language an article is not written in
        Given the blog has a published article "Brewing guide"
        When I read the "Brewing guide" article
        And I switch to "es_ES"
        Then I should be browsing the blog in "es_ES"

    @ui
    Scenario: Switching the language of a category
        Given the blog has a category "Coffee"
        And the "Coffee" category is called "Café" in "es_ES"
        When I browse the "Coffee" category
        And I switch to "es_ES"
        Then I should be browsing the category at "cafe" in "es_ES"

    @ui
    Scenario: Switching to a language a category is not written in
        Given the blog has a category "Coffee"
        When I browse the "Coffee" category
        And I switch to "es_ES"
        Then I should be browsing the blog in "es_ES"

    @ui
    Scenario: Switching the language of a tag
        Given the blog has a tag "Hot drinks"
        And the "Hot drinks" tag is called "Bebidas calientes" in "es_ES"
        When I browse the "Hot drinks" tag
        And I switch to "es_ES"
        Then I should be browsing the tag at "bebidas-calientes" in "es_ES"

    @ui
    Scenario: Switching the language of an author
        Given the blog has an author "Jane Doe"
        When I browse the articles of "Jane Doe"
        And I switch to "es_ES"
        Then I should be browsing the author at "jane-doe" in "es_ES"

    @ui
    Scenario: Switching the language of a month
        When I browse the archive of "2026-05"
        And I switch to "es_ES"
        Then I should be browsing the archive of "2026-05" in "es_ES"

    @ui
    Scenario: Switching the language of the store outside the blog
        When I visit the store
        And I switch to "es_ES"
        Then I should be in the store in "es_ES"
