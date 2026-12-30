# Index Archive

Index Archive uses the equity holdings of an ETF to explore how the composition of the index it tracks may have changed over time.

## Language

### Index and fund

**Index**

A benchmark defined by rules for selecting and weighting its constituents. The MSCI World is the **Index** that URTH tracks.

**Index Constituent**

A **Security** included in an **Index** on a given date. An **ETF Holding** alone cannot establish index membership.

**ETF**

An exchange-traded fund. Each fund has its own history of reported holdings, even when several funds track the same **Index**.

**Reference ETF**

The **ETF** whose reported holdings serve as a proxy for the composition of an **Index**. Each historical series comes from a single fund.

### Securities and positions

**Security**

An individual financial instrument. Alphabet Class A and Alphabet Class C are two distinct securities issued by the same company.

_Avoid_ using “company” as a synonym.

**ISIN**

An international identifier for a **Security**. A corporate action can replace one ISIN with another.

**Reported Name**

The name used for a **Security** in a particular **Filing**. A difference in spelling or wording alone does not establish a formal name change.

**Display Name**

The **Reported Name** from the latest **Report Date** on which the **Security** appears in the available **Equity Snapshots**. This name also identifies the **Security** in earlier snapshots.

**ETF Holding**

A position in a **Security** reported by an **ETF** for a particular **Report Date**. A position can be reported without an **ISIN**.

**Reported Weight**

The value of an **ETF Holding** as a percentage of the fund’s net assets, as reported in the **Filing**. The denominator includes the entire fund even when only common and preferred equities are shown.

_Avoid_ “index weight”.

### Reporting

**Filing**

A report submitted to the SEC. A Form N-PORT filing describes the fund’s portfolio as of its **Report Date**.

**Report Date**

The date the reported positions refer to.

**Filing Date**

The date the SEC records the submission of a **Filing**.

**Amendment**

A **Filing** that corrects or supplements an earlier **Filing** for the same **ETF** and **Report Date**.

### Portfolio history

**Snapshot**

The reported portfolio of one **ETF** as of one **Report Date**. A confirmed **Amendment** revises the same snapshot.

**Equity Snapshot**

The portion of a **Snapshot** covering all reported common and preferred equities. Each position retains its **Reported Weight**.

**Holding Rank**

The position of an **ETF Holding** within one **Equity Snapshot** when ordered by **Reported Weight** from highest to lowest.

**Absolute Weight Change**

The later **Reported Weight** minus the earlier one for the same **Security** in the same **ETF**, expressed in percentage points.

**Relative Weight Change**

The **Absolute Weight Change** divided by the earlier **Reported Weight**, expressed as a percentage. It is undefined when the earlier weight is zero.

**Added Holding**

An **ETF Holding** observed in the later of two compared **Equity Snapshots** and absent from the earlier one. This can include a previously held **Security**.

**Removed Holding**

An **ETF Holding** observed in the earlier of two compared **Equity Snapshots** and absent from the later one. The comparison alone cannot establish when or why it disappeared.
