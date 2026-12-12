# 4b. Apply halal checks YOU did yourself (data/halal_verified.csv), if the file exists
HALAL_FILE = DATA / "halal_verified.csv"
applied = 0
if HALAL_FILE.exists():
    hv = pd.read_csv(HALAL_FILE, dtype=str).fillna("")
    hv = hv.apply(lambda col: col.str.strip())
    hv = hv[hv["halal_status"] != ""]                       # only rows you filled in
    index_of = {(n, c): i for i, (n, c) in enumerate(zip(rest["restaurant_name"], rest["city"]))}
    problems = []
    for row in hv.itertuples(index=False):
        i = index_of.get((row.restaurant_name, row.city))
        if i is None:
            problems.append(f"{row.restaurant_name} ({row.city}): not found in the dataset")
        elif row.halal_status not in HALAL_VALUES:
            problems.append(f"{row.restaurant_name}: halal_status must be one of {sorted(HALAL_VALUES)}")
        elif row.halal_status == "halal_certified" and (row.halal_source == "" or row.checked_on == ""):
            problems.append(f"{row.restaurant_name}: halal_certified needs halal_source AND checked_on")
        else:
            source = row.halal_source
            if row.checked_on:
                source = f"{source} (checked {row.checked_on})".strip()
            rest.loc[i, "halal_status"] = row.halal_status
            rest.loc[i, "halal_source"] = source if source else rest.loc[i, "halal_source"]
            applied += 1
    if problems:
        raise SystemExit("STOP - fix these rows in halal_verified.csv:\n  " + "\n  ".join(problems))
log(f"Halal checks applied from halal_verified.csv: {applied}")