-- Migration: Add financial and return rate fields to startups table
ALTER TABLE startups 
ADD COLUMN equity_structure TEXT AFTER description,
ADD COLUMN financial_doc_path VARCHAR(255) AFTER industry,
ADD COLUMN recommended_return_rate DECIMAL(5, 2) AFTER followers_count,
ADD COLUMN founder_return_rate DECIMAL(5, 2) AFTER recommended_return_rate;
