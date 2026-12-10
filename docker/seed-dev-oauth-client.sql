INSERT IGNORE INTO client (
    id,
    random_id,
    redirect_uris,
    secret,
    allowed_grant_types,
    name
) VALUES (
    1,
    '4j2w0q3bwjcwkskgcg4gwcc84gs8k44gwooo0k4sgsg8k8o4ck',
    '["http://localhost:8080/api/doc/oauth2-redirect"]',
    '4tpcf73xvdesos0o0o8kg8c0cs84g4ggosows4g4scsk48sccg',
    '["authorization_code","refresh_token"]',
    'Local V2 API Docs'
);
