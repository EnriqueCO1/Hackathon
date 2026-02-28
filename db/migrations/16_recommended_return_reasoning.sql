-- Migration: Add recommended return reasoning to startups
ALTER TABLE startups
ADD COLUMN recommended_return_reasoning TEXT AFTER recommended_return_rate;
